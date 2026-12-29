#!/usr/local/munkireport/munkireport-python3

"""Collect a WhatCable port snapshot for MunkiReport."""

import json
import os
import plistlib
import subprocess

VERSION = "1.0.11"

# CIOCableCapability.speedLabel. cableSpeed is a floor on cable capability.
CIO_LINK_SPEED = {
    2: "20 Gbps capable",
    3: "40 Gbps capable",
    4: "80 Gbps capable",
}

TUNNEL_LABELS = {
    "pcieDown": "PCIe",
    "pcieUp": "PCIe",
    "usb3Down": "USB 3",
    "dpOut": "DisplayPort",
    "dpIn": "DisplayPort",
}

BINARY_CANDIDATES = (
    "/usr/local/whatcable/whatcable",
    "/usr/local/bin/whatcable",
    "/opt/homebrew/bin/whatcable",
    "/Applications/WhatCable.app/Contents/Helpers/whatcable",
)

JSON_TIMEOUT = 20

CABLE_FAULT = ("cableLimit",)
OTHER_WARNING = ("cableContradictsActive", "degraded", "hostLimit")


def text(value, limit):
    """Return a trimmed string, or an empty string."""
    if value is None:
        return ""
    cleaned = " ".join(str(value).split())
    return cleaned[:limit]


def short_port_name(name):
    """Drop WhatCable's Port- prefix. USB-C@1, not Port-USB-C@1."""
    name = text(name, 64)
    if name.startswith("Port-"):
        return name[5:]
    return name


def verdict_for(bottleneck):
    """Map a WhatCable data-link code onto a widget bucket."""
    if bottleneck in CABLE_FAULT:
        return "cable"
    if bottleneck in OTHER_WARNING:
        return "warning"
    if bottleneck == "deviceLimit":
        return "device"
    if bottleneck == "fine":
        return "fine"
    if bottleneck:
        return "warning"
    return "none"


def display_verdict_for(bottleneck):
    """Map a WhatCable display bottleneck onto a widget bucket."""
    if not bottleneck:
        return "none"
    if bottleneck == "fine":
        return "fine"
    if bottleneck == "belowMonitorMax":
        return "settings"
    # Link rate / mode not readable — informational, not a cable fault.
    if bottleneck == "unknownMode":
        return "unknown"
    lowered = bottleneck.lower()
    if "cable" in lowered:
        return "cable"
    return "warning"


def charging_verdict_for(bottleneck):
    """Map charging.bottleneck onto a widget bucket (short codes for DB)."""
    if not bottleneck:
        return "none"
    # fine / macLimit = normal (battery full, Mac drawing less) — not a warning
    if bottleneck in ("fine", "macLimit"):
        return "none"
    if bottleneck == "possibleCableLimit":
        return "cable"
    return "other"


def display_mode(mode):
    """Format currentMode as WxH@Hz."""
    if not isinstance(mode, dict):
        return ""
    width = mode.get("width")
    height = mode.get("height")
    refresh = mode.get("refreshHz")
    if not isinstance(width, (int, float)) or not isinstance(height, (int, float)):
        return ""
    w = int(width)
    h = int(height)
    if isinstance(refresh, (int, float)):
        hz = plain_number(refresh)
        if hz:
            return "%sx%s@%s" % (w, h, hz)
    return "%sx%s" % (w, h)


def format_bullets(port):
    """Prefer bulletGroups (source headers); fall back to flat bullets."""
    groups = port.get("bulletGroups")
    lines = []
    if isinstance(groups, list):
        for group in groups:
            if not isinstance(group, dict):
                continue
            header = text(group.get("header"), 200)
            if header:
                lines.append(header)
            for item in group.get("lines") or []:
                line = text(item, 300)
                if line:
                    # Leading bullet survives model clip_block trim; indent does not.
                    lines.append("• " + line)
    if not lines:
        for bullet in port.get("bullets") or []:
            line = text(bullet, 300)
            if line:
                lines.append(line)
    if not lines:
        return ""
    return "\n".join(lines)[:4000]


def adapter_fields(adapter):
    """Machine-level AC/MagSafe adapter from the top-level JSON object."""
    fields = {}
    if not isinstance(adapter, dict):
        return fields
    name = text(adapter.get("name"), 255)
    if name:
        fields["adapter_name"] = name
    source = text(adapter.get("source"), 32)
    if source:
        fields["adapter_source"] = source
    watts = adapter.get("watts")
    if isinstance(watts, bool):
        watts = None
    if isinstance(watts, (int, float)):
        fields["adapter_watts"] = int(watts)
    return fields


def port_has_power_adapter(port):
    """True when this port is the one drawing or negotiating charger power."""
    if not isinstance(port, dict):
        return False
    charging = port.get("charging")
    if isinstance(charging, dict) and charging:
        return True
    sources = port.get("powerSources")
    if not isinstance(sources, list):
        return False
    for source in sources:
        if not isinstance(source, dict):
            continue
        negotiated = source.get("negotiated")
        if isinstance(negotiated, dict) and negotiated.get("powerW") is not None:
            return True
    return False


def find_binary():
    """Return the first installed WhatCable CLI, if any."""
    for path in BINARY_CANDIDATES:
        if os.path.isfile(path) and os.access(path, os.X_OK):
            return path
    return None


def run_whatcable(binary, args):
    """Run the CLI and return (returncode, stdout, stderr)."""
    try:
        proc = subprocess.run(
            [binary] + list(args),
            stdout=subprocess.PIPE,
            stderr=subprocess.PIPE,
            timeout=JSON_TIMEOUT,
            check=False,
        )
    except (OSError, subprocess.TimeoutExpired) as exc:
        return 1, "", str(exc)
    return proc.returncode, proc.stdout.decode("utf-8", "replace"), proc.stderr.decode("utf-8", "replace")


def machine_fields(tool_status, tool_version, is_desktop, error_detail="", adapter=None):
    """Fields copied onto every row from this check-in."""
    row = {
        "tool_status": tool_status,
        "tool_version": text(tool_version, 32),
        "is_desktop": bool(is_desktop),
        "port_name": "",
        "connection_active": False,
        "status": "",
        "headline": "",
        "trust_tier": "none",
        "cable_emarker": False,
        "cable_speed": "",
        "cable_current": "",
        "cable_vendor": "",
        "cable_type": "",
        "data_bottleneck": "",
        "data_verdict": "none",
        "data_summary": "",
        "device_kind": "",
        "device_vendor": "",
        "display_name": "",
        "display_verdict": "none",
        "charging_verdict": "none",
        "transports": "",
    }
    row.update(adapter_fields(adapter))
    if error_detail:
        row["error_detail"] = text(error_detail, 255)
    return row


def device_outline(nodes, depth=0, lines=None):
    """Names and speeds only. Skip serial numbers and location IDs."""
    if lines is None:
        lines = []
    if not isinstance(nodes, list) or len(lines) >= 40:
        return lines
    for node in nodes:
        if not isinstance(node, dict) or len(lines) >= 40:
            break
        name = text(node.get("name"), 120)
        vendor = text(node.get("vendorName"), 80)
        if name and vendor and vendor.lower() not in name.lower():
            label = name + " (" + vendor + ")"
        else:
            label = name or vendor
        speed = text(node.get("speed"), 80)
        if label:
            line = ("↳ " * depth) + label
            if speed:
                line += " — " + speed
            lines.append(line)
        children = node.get("children")
        if isinstance(children, list):
            device_outline(children, depth + 1, lines)
    return lines


def port_devices(port, other_usb):
    """USB devices on this port.

    WhatCable sometimes leaves the tree on the port and sometimes in
    otherUSBDevices, named by behindPort. Serial numbers are not copied.
    """
    own = port.get("devices") if isinstance(port.get("devices"), list) else []
    groups = []
    if isinstance(other_usb, dict):
        groups = [other_usb]
    elif isinstance(other_usb, list):
        groups = [item for item in other_usb if isinstance(item, dict)]
    extra = []
    port_name = port.get("name")
    for group in groups:
        devices = group.get("devices")
        if group.get("behindPort") == port_name and isinstance(devices, list):
            extra.extend(devices)
    return own + extra


def downstream_switches(port, switches):
    """Thunderbolt devices downstream of this port. Host switches are skipped."""
    index = port.get("thunderboltSwitchIndex")
    if index is None or not isinstance(switches, list):
        return []
    found = []
    for switch in switches:
        if not isinstance(switch, dict):
            continue
        if switch.get("parentSwitchIndex") != index or not switch.get("depth"):
            continue
        found.append(switch)
    return found


def plain_number(value):
    """Format a JSON number without a trailing .0."""
    if isinstance(value, bool) or not isinstance(value, (int, float)):
        return ""
    if value == int(value):
        return str(int(value))
    return ("%.2f" % value).rstrip("0").rstrip(".")


def cio_raw(port):
    """CIO fields WhatCable does not label yet, shown as key: value."""
    cio = port.get("cio") if isinstance(port.get("cio"), dict) else None
    if not cio:
        return ""
    order = (
        "cableGeneration",
        "generation",
        "asymmetricModeSupported",
        "legacyAdapter",
        "linkTrainingMode",
    )
    labeled_speed = cio.get("cableSpeed")
    if isinstance(labeled_speed, float) and labeled_speed == int(labeled_speed):
        labeled_speed = int(labeled_speed)
    skip = set()
    if labeled_speed in CIO_LINK_SPEED:
        skip.add("cableSpeed")
    lines = []
    seen = set()
    for key in list(order) + [key for key in cio if key not in order and key not in skip]:
        if key not in cio or key in seen:
            continue
        seen.add(key)
        value = cio.get(key)
        if isinstance(value, bool):
            shown = "true" if value else "false"
        elif value is None:
            shown = "null"
        else:
            shown = text(value, 80)
        lines.append(key + ": " + shown)
    return "\n".join(lines)[:1000]


def live_link(port):
    """Live data speed. CIO cableSpeed is the Thunderbolt controller, not the e-marker."""
    cio = port.get("cio") if isinstance(port.get("cio"), dict) else {}
    speed = cio.get("cableSpeed")
    if isinstance(speed, float) and speed == int(speed):
        speed = int(speed)
    label = CIO_LINK_SPEED.get(speed, "")
    if label and cio.get("legacyAdapter"):
        label += ", legacy adapter"
    if label:
        return label
    transports = port.get("transports") if isinstance(port.get("transports"), dict) else {}
    return text(transports.get("usb3Speed"), 128)


def power_contract(sources):
    """Negotiated USB-PD contract. Skip the tiny Brick ID fallback when PD is present."""
    if not isinstance(sources, list):
        return ""
    parts = []
    saw_pd = False
    for source in sources:
        if not isinstance(source, dict):
            continue
        name = text(source.get("name"), 40)
        if name == "USB-PD":
            saw_pd = True
        negotiated = source.get("negotiated") if isinstance(source.get("negotiated"), dict) else {}
        volts = plain_number(negotiated.get("voltageV"))
        amps = plain_number(negotiated.get("currentA"))
        watts = plain_number(negotiated.get("powerW"))
        deal = ""
        if volts and amps and watts:
            deal = "%sV @ %sA (%sW)" % (volts, amps, watts)
        elif watts:
            deal = watts + "W"
        offers = []
        for option in source.get("options") or []:
            if not isinstance(option, dict):
                continue
            offer = plain_number(option.get("powerW"))
            if offer and offer + "W" not in offers and offer + "W" != watts + "W":
                offers.append(offer + "W")
        if name == "Brick ID" and saw_pd and not deal:
            continue
        sentence = name
        if deal:
            sentence = (sentence + " " if sentence else "") + deal
        if offers:
            sentence = (sentence + ". " if sentence else "") + "Also offers " + ", ".join(offers)
        sentence = sentence.strip()
        if sentence:
            parts.append(sentence)
    return text(". ".join(parts), 255)


def accessory_access(entries):
    """Transports macOS is actually restricting. Supervised-but-open is not a cable fault."""
    if not isinstance(entries, list):
        return ""
    lines = []
    for entry in entries:
        if not isinstance(entry, dict):
            continue
        if not entry.get("transportRestricted") and not entry.get("identificationRestricted"):
            continue
        transport = text(entry.get("transportType"), 16)
        state = text(entry.get("stateDescription"), 40)
        profile = text(entry.get("profileDescription"), 80)
        bits = [bit for bit in (transport, "restricted", state, profile) if bit]
        if bits:
            lines.append(" — ".join(bits))
    return "\n".join(lines)[:1000]


def active_tunnels(switches):
    """PCIe, USB, and DisplayPort tunnels. The lane adapters are the cable link itself."""
    lines = []
    for switch in switches:
        vendor = text(switch.get("vendorName"), 80)
        model = text(switch.get("modelName"), 80)
        name = " ".join(part for part in (vendor, model) if part)
        seen = set()
        for switch_port in switch.get("ports") or []:
            if not isinstance(switch_port, dict) or not switch_port.get("linkActive"):
                continue
            kind = TUNNEL_LABELS.get(switch_port.get("adapterType"))
            if not kind or kind in seen:
                continue
            seen.add(kind)
            lines.append(kind + (" → " + name if name else ""))
    return "\n".join(lines)[:1000]


def thunderbolt_peer(port, switches):
    """Downstream Thunderbolt device hanging off this port, with its link speed."""
    peers = []
    for switch in downstream_switches(port, switches):
        vendor = text(switch.get("vendorName"), 80)
        model = text(switch.get("modelName"), 80)
        name = " ".join(part for part in (vendor, model) if part)
        label = ""
        for switch_port in switch.get("ports") or []:
            if isinstance(switch_port, dict) and switch_port.get("linkActive") and switch_port.get("linkLabel"):
                label = text(switch_port.get("linkLabel"), 80)
                break
        if name and label:
            peers.append(name + " — " + label)
        elif name:
            peers.append(name)
    return text("; ".join(peers), 255)


def flatten_port(port, tool_version, is_desktop, switches, other_usb=None, adapter=None):
    """Flatten one WhatCable port object."""
    if not isinstance(port, dict):
        return None

    cable = port.get("cable") if isinstance(port.get("cable"), dict) else {}
    data_link = port.get("dataLink") if isinstance(port.get("dataLink"), dict) else {}
    device = port.get("device") if isinstance(port.get("device"), dict) else {}
    trust = port.get("trust") if isinstance(port.get("trust"), dict) else {}
    transports = port.get("transports") if isinstance(port.get("transports"), dict) else {}
    displays = port.get("displays") if isinstance(port.get("displays"), list) else []

    bottleneck = text(data_link.get("bottleneck"), 64)
    trust_tier = text(trust.get("tier"), 16) or "none"
    if trust_tier not in ("green", "amber", "red", "none"):
        trust_tier = "none"

    active = transports.get("active") if isinstance(transports.get("active"), list) else []
    transport_bits = [str(item) for item in active]
    dp_lanes = text(transports.get("displayPortLanes"), 80)
    if dp_lanes and dp_lanes not in transport_bits:
        transport_bits.append(dp_lanes)

    display = displays[0] if displays and isinstance(displays[0], dict) else {}
    display_name = text(display.get("monitorName"), 255)
    display_bottleneck = text(display.get("bottleneck"), 64)

    # Adapter is machine-level; only attach it to the port that is charging/PD.
    row = machine_fields("ok", tool_version, is_desktop)
    if port_has_power_adapter(port):
        row.update(adapter_fields(adapter))
    row.update({
        "port_name": short_port_name(port.get("name")),
        "connection_active": bool(port.get("connectionActive")),
        "status": text(port.get("status"), 64),
        "headline": text(port.get("headline"), 255),
        "trust_tier": trust_tier,
        "cable_emarker": bool(cable),
        "cable_speed": text(cable.get("speed"), 128),
        "cable_current": text(cable.get("currentRating"), 32),
        "cable_vendor": text(cable.get("vendorName"), 255),
        "cable_type": text(cable.get("type"), 32),
        "cable_plug_type": text(cable.get("plugType"), 32),
        "cable_type_source": text(cable.get("typeSource"), 32),
        "data_bottleneck": bottleneck,
        "data_verdict": verdict_for(bottleneck),
        "data_summary": text(data_link.get("summary"), 255),
        "data_detail": text(data_link.get("detail"), 1000),
        "subtitle": text(port.get("subtitle"), 255),
        "device_kind": text(device.get("kind"), 128),
        "device_vendor": text(device.get("vendorName"), 255),
        "display_name": display_name,
        "display_summary": text(display.get("summary"), 255),
        "display_detail": text(display.get("detail"), 1000),
        "display_bottleneck": display_bottleneck,
        "display_verdict": display_verdict_for(display_bottleneck),
        "display_mode": display_mode(display.get("currentMode")),
        "display_cable_assessment": text(display.get("cableAssessment"), 64),
        "transports": text(", ".join(transport_bits), 255),
    })

    watts = cable.get("maxWatts")
    if isinstance(watts, bool):
        watts = None
    if isinstance(watts, (int, float)):
        row["cable_watts"] = int(watts)

    if cable:
        row["cable_certified"] = bool(cable.get("certification") or cable.get("certID"))

    charging = port.get("charging") if isinstance(port.get("charging"), dict) else {}
    charging_summary = text(charging.get("summary"), 255)
    charging_detail = text(charging.get("detail"), 1000)
    charging_bottleneck = text(charging.get("bottleneck"), 64)
    if charging_summary:
        row["charging_summary"] = charging_summary
    if charging_detail:
        row["charging_detail"] = charging_detail
    if charging_bottleneck:
        row["charging_bottleneck"] = charging_bottleneck
    row["charging_verdict"] = charging_verdict_for(charging_bottleneck)
    rated = charging.get("chargerRatedW")
    offered = charging.get("offeredW")
    if isinstance(rated, bool):
        rated = None
    if isinstance(offered, bool):
        offered = None
    if isinstance(rated, (int, float)):
        row["charger_rated_w"] = int(rated)
    if isinstance(offered, (int, float)):
        row["offered_w"] = int(offered)

    bullets = format_bullets(port)
    if bullets:
        row["bullets"] = bullets

    peer = thunderbolt_peer(port, switches)
    if peer:
        row["thunderbolt_peer"] = peer

    link = live_link(port)
    if link:
        row["live_link"] = link

    raw = cio_raw(port)
    if raw:
        row["cio_raw"] = raw

    contract = power_contract(port.get("powerSources"))
    if contract:
        row["power_contract"] = contract

    access = accessory_access(port.get("trm"))
    if access:
        row["accessory_access"] = access

    tunnels = active_tunnels(downstream_switches(port, switches))
    if tunnels:
        row["tunnels"] = tunnels

    devices = "\n".join(device_outline(port_devices(port, other_usb)))
    if devices:
        row["connected_devices"] = devices[:4000]

    if not row["port_name"]:
        return None
    return row


def collect():
    """Return a list of plist dicts. Always at least one row."""
    binary = find_binary()
    if not binary:
        return [machine_fields("not_installed", "", False)]

    version_code, version_out, version_err = run_whatcable(binary, ["--version"])
    tool_version = text(version_out, 32) if version_code == 0 else ""

    code, stdout, stderr = run_whatcable(binary, ["--json"])
    if code != 0 or not stdout.strip():
        detail = stderr or version_err or "whatcable --json failed"
        return [machine_fields("error", tool_version, False, detail)]

    try:
        payload = json.loads(stdout)
    except ValueError:
        return [machine_fields("error", tool_version, False, "whatcable --json was not valid JSON")]

    if not isinstance(payload, dict):
        return [machine_fields("error", tool_version, False, "whatcable --json had an unexpected shape")]

    is_desktop = bool(payload.get("isDesktopMac"))
    ports = payload.get("ports")
    if not isinstance(ports, list):
        return [machine_fields("error", tool_version, is_desktop, "whatcable --json did not include ports")]

    switches = payload.get("thunderboltSwitches")
    if not isinstance(switches, list):
        switches = []
    other_usb = payload.get("otherUSBDevices")
    adapter = payload.get("adapter")

    rows = []
    for port in ports:
        row = flatten_port(port, tool_version, is_desktop, switches, other_usb, adapter)
        if row:
            rows.append(row)

    if not rows:
        empty = machine_fields("ok", tool_version, is_desktop, adapter=adapter)
        rows.append(empty)
    return rows


def write_plist(rows):
    """Overwrite the cache plist so a failed run cannot reuse the previous snapshot."""
    cachedir = os.path.join(os.path.dirname(os.path.realpath(__file__)), "cache")
    if not os.path.isdir(cachedir):
        os.makedirs(cachedir)
    output_plist = os.path.join(cachedir, "whatcable.plist")
    with open(output_plist, "wb") as handle:
        plistlib.dump(rows, handle, fmt=plistlib.FMT_XML)


def main():
    """Collect and write. Exit 0 even when WhatCable is missing."""
    try:
        write_plist(collect())
    except Exception as exc:
        try:
            write_plist([machine_fields("error", "", False, str(exc))])
        except Exception:
            pass


if __name__ == "__main__":
    main()
