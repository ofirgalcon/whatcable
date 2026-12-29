<?php

use CFPropertyList\CFPropertyList;

class Whatcable_model extends \Model
{
    public function __construct($serial = '')
    {
        parent::__construct('id', 'whatcable');
        $this->rs['id'] = '';
        $this->rs['serial_number'] = $serial;
        $this->rs['tool_status'] = '';
        $this->rs['tool_version'] = null;
        $this->rs['is_desktop'] = null;
        $this->rs['port_name'] = null;
        $this->rs['connection_active'] = null;
        $this->rs['status'] = null;
        $this->rs['headline'] = null;
        $this->rs['subtitle'] = null;
        $this->rs['trust_tier'] = null;
        $this->rs['cable_emarker'] = null;
        $this->rs['cable_speed'] = null;
        $this->rs['cable_watts'] = null;
        $this->rs['cable_current'] = null;
        $this->rs['cable_vendor'] = null;
        $this->rs['cable_type'] = null;
        $this->rs['cable_certified'] = null;
        $this->rs['data_bottleneck'] = null;
        $this->rs['data_verdict'] = null;
        $this->rs['data_summary'] = null;
        $this->rs['data_detail'] = null;
        $this->rs['charging_summary'] = null;
        $this->rs['charging_detail'] = null;
        $this->rs['bullets'] = null;
        $this->rs['thunderbolt_peer'] = null;
        $this->rs['live_link'] = null;
        $this->rs['cio_raw'] = null;
        $this->rs['power_contract'] = null;
        $this->rs['accessory_access'] = null;
        $this->rs['tunnels'] = null;
        $this->rs['connected_devices'] = null;
        $this->rs['device_kind'] = null;
        $this->rs['device_vendor'] = null;
        $this->rs['display_name'] = null;
        $this->rs['display_summary'] = null;
        $this->rs['display_detail'] = null;
        $this->rs['display_bottleneck'] = null;
        $this->rs['display_verdict'] = null;
        $this->rs['display_mode'] = null;
        $this->rs['display_cable_assessment'] = null;
        $this->rs['charging_bottleneck'] = null;
        $this->rs['charging_verdict'] = null;
        $this->rs['charger_rated_w'] = null;
        $this->rs['offered_w'] = null;
        $this->rs['adapter_name'] = null;
        $this->rs['adapter_watts'] = null;
        $this->rs['adapter_source'] = null;
        $this->rs['cable_plug_type'] = null;
        $this->rs['cable_type_source'] = null;
        $this->rs['transports'] = null;
        $this->rs['error_detail'] = null;

        $this->serial_number = $serial;
    }

    /**
     * Replace this Mac's rows with the uploaded snapshot.
     *
     * @param string $plist
     **/
    public function process($plist)
    {
        if (! $plist) {
            throw new Exception("Error Processing Request: No property list found", 1);
        }

        $parser = new CFPropertyList();
        $parser->parse($plist, CFPropertyList::FORMAT_XML);
        $rows = $parser->toArray();

        if (is_array($rows) && array_key_exists('tool_status', $rows)) {
            $rows = array($rows);
        }
        if (! is_array($rows)) {
            return;
        }

        $valid = array();
        foreach ($rows as $row) {
            if (! is_array($row) || empty($row['tool_status'])) {
                continue;
            }
            $status = $this->clip($row['tool_status'], 32);
            if (! in_array($status, array('ok', 'not_installed', 'error'), true)) {
                continue;
            }
            $valid[] = $row;
        }

        if (! $valid) {
            return;
        }

        $this->deleteWhere('serial_number=?', $this->serial_number);

        foreach ($valid as $row) {
            $this->id = '';
            $this->serial_number = $this->serial_number;
            $this->apply_row($row);
            $this->save();
        }
    }

    /**
     * Copy a whitelisted client row onto the model.
     *
     * @param array $row
     **/
    private function apply_row($row)
    {
        $this->tool_status = $this->clip($row['tool_status'], 32);
        $this->tool_version = $this->clip(isset($row['tool_version']) ? $row['tool_version'] : '', 32);
        $this->is_desktop = $this->as_bool(isset($row['is_desktop']) ? $row['is_desktop'] : null);
        $this->port_name = $this->short_port_name($this->clip(isset($row['port_name']) ? $row['port_name'] : '', 64));
        $this->connection_active = $this->as_bool(isset($row['connection_active']) ? $row['connection_active'] : null);
        $this->status = $this->clip(isset($row['status']) ? $row['status'] : '', 64);
        $this->headline = $this->clip(isset($row['headline']) ? $row['headline'] : '', 255);
        $this->subtitle = str_replace('Port-', '', $this->clip(isset($row['subtitle']) ? $row['subtitle'] : '', 255));
        $this->trust_tier = $this->bucket(
            isset($row['trust_tier']) ? $row['trust_tier'] : '',
            array('green', 'amber', 'red', 'none')
        );
        $this->cable_emarker = $this->as_bool(isset($row['cable_emarker']) ? $row['cable_emarker'] : null);
        $this->cable_speed = $this->clip(isset($row['cable_speed']) ? $row['cable_speed'] : '', 128);
        $this->cable_watts = $this->as_int(isset($row['cable_watts']) ? $row['cable_watts'] : null);
        $this->cable_current = $this->clip(isset($row['cable_current']) ? $row['cable_current'] : '', 32);
        $this->cable_vendor = $this->clip(isset($row['cable_vendor']) ? $row['cable_vendor'] : '', 255);
        $this->cable_type = $this->clip(isset($row['cable_type']) ? $row['cable_type'] : '', 32);
        $this->cable_certified = array_key_exists('cable_certified', $row)
            ? $this->as_bool($row['cable_certified'])
            : null;
        $this->data_bottleneck = $this->clip(isset($row['data_bottleneck']) ? $row['data_bottleneck'] : '', 64);
        $this->data_verdict = $this->bucket(
            isset($row['data_verdict']) ? $row['data_verdict'] : '',
            array('cable', 'warning', 'fine', 'device', 'none')
        );
        $this->data_summary = $this->clip(isset($row['data_summary']) ? $row['data_summary'] : '', 255);
        $this->data_detail = $this->clip_block(isset($row['data_detail']) ? $row['data_detail'] : '', 1000);
        $this->charging_summary = $this->clip(isset($row['charging_summary']) ? $row['charging_summary'] : '', 255);
        $this->charging_detail = $this->clip_block(isset($row['charging_detail']) ? $row['charging_detail'] : '', 1000);
        $this->charging_bottleneck = $this->clip(isset($row['charging_bottleneck']) ? $row['charging_bottleneck'] : '', 64);
        // Derive from bottleneck (do not trust client charging_verdict).
        $this->charging_verdict = $this->charging_verdict_for($this->charging_bottleneck);
        $this->charger_rated_w = $this->as_int(isset($row['charger_rated_w']) ? $row['charger_rated_w'] : null);
        $this->offered_w = $this->as_int(isset($row['offered_w']) ? $row['offered_w'] : null);
        $this->bullets = $this->clip_block(isset($row['bullets']) ? $row['bullets'] : '', 4000);
        $this->thunderbolt_peer = $this->clip(isset($row['thunderbolt_peer']) ? $row['thunderbolt_peer'] : '', 255);
        $this->live_link = $this->clip(isset($row['live_link']) ? $row['live_link'] : '', 128);
        $this->cio_raw = $this->clip_block(isset($row['cio_raw']) ? $row['cio_raw'] : '', 1000);
        $this->power_contract = $this->clip(isset($row['power_contract']) ? $row['power_contract'] : '', 255);
        $this->accessory_access = $this->clip_block(isset($row['accessory_access']) ? $row['accessory_access'] : '', 1000);
        $this->tunnels = $this->clip_block(isset($row['tunnels']) ? $row['tunnels'] : '', 1000);
        $this->connected_devices = $this->clip_block(isset($row['connected_devices']) ? $row['connected_devices'] : '', 4000);
        $this->device_kind = $this->clip(isset($row['device_kind']) ? $row['device_kind'] : '', 128);
        $this->device_vendor = $this->clip(isset($row['device_vendor']) ? $row['device_vendor'] : '', 255);
        $this->display_name = $this->clip(isset($row['display_name']) ? $row['display_name'] : '', 255);
        $this->display_summary = $this->clip(isset($row['display_summary']) ? $row['display_summary'] : '', 255);
        $this->display_detail = $this->clip_block(isset($row['display_detail']) ? $row['display_detail'] : '', 1000);
        $this->display_bottleneck = $this->clip(isset($row['display_bottleneck']) ? $row['display_bottleneck'] : '', 64);
        // Derive from bottleneck (do not trust client display_verdict).
        $this->display_verdict = $this->display_verdict_for($this->display_bottleneck);
        $this->display_mode = $this->clip(isset($row['display_mode']) ? $row['display_mode'] : '', 64);
        $this->display_cable_assessment = $this->clip(
            isset($row['display_cable_assessment']) ? $row['display_cable_assessment'] : '',
            64
        );
        $this->adapter_name = $this->clip(isset($row['adapter_name']) ? $row['adapter_name'] : '', 255);
        $this->adapter_watts = $this->as_int(isset($row['adapter_watts']) ? $row['adapter_watts'] : null);
        $this->adapter_source = $this->clip(isset($row['adapter_source']) ? $row['adapter_source'] : '', 32);
        $this->cable_plug_type = $this->clip(isset($row['cable_plug_type']) ? $row['cable_plug_type'] : '', 32);
        $this->cable_type_source = $this->clip(isset($row['cable_type_source']) ? $row['cable_type_source'] : '', 32);
        $this->transports = $this->clip(isset($row['transports']) ? $row['transports'] : '', 255);
        $this->error_detail = $this->clip(isset($row['error_detail']) ? $row['error_detail'] : '', 255);

        foreach (array(
            'tool_version', 'port_name', 'status', 'headline', 'subtitle', 'cable_speed', 'cable_current',
            'cable_vendor', 'cable_type', 'cable_plug_type', 'cable_type_source', 'data_bottleneck',
            'data_summary', 'data_detail', 'charging_summary', 'charging_detail', 'charging_bottleneck',
            'bullets', 'thunderbolt_peer', 'live_link', 'cio_raw', 'power_contract', 'accessory_access',
            'tunnels', 'connected_devices', 'device_kind', 'device_vendor', 'display_name',
            'display_summary', 'display_detail', 'display_bottleneck', 'display_mode',
            'display_cable_assessment', 'adapter_name', 'adapter_source', 'transports', 'error_detail',
        ) as $key) {
            if ($this->rs[$key] === '') {
                $this->rs[$key] = null;
            }
        }
    }

    /**
     * Drop WhatCable's Port- prefix.
     *
     * @param string $name
     * @return string
     */
    private function short_port_name($name)
    {
        if (strpos($name, 'Port-') === 0) {
            return substr($name, 5);
        }
        return $name;
    }

    /**
     * Map charging.bottleneck onto a widget bucket.
     * fine / macLimit are normal (battery full, Mac drawing less) — not warnings.
     *
     * @param string $bottleneck
     * @return string
     */
    private function charging_verdict_for($bottleneck)
    {
        if ($bottleneck === '') {
            return 'none';
        }
        if ($bottleneck === 'fine' || $bottleneck === 'macLimit') {
            return 'none';
        }
        if ($bottleneck === 'possibleCableLimit') {
            return 'cable';
        }
        return 'other';
    }

    /**
     * Map display.bottleneck onto a widget bucket.
     * unknownMode is informational (link rate unread), not a cable warning.
     *
     * @param string $bottleneck
     * @return string
     */
    private function display_verdict_for($bottleneck)
    {
        if ($bottleneck === '') {
            return 'none';
        }
        if ($bottleneck === 'fine') {
            return 'fine';
        }
        if ($bottleneck === 'belowMonitorMax') {
            return 'settings';
        }
        if ($bottleneck === 'unknownMode') {
            return 'unknown';
        }
        if (stripos($bottleneck, 'cable') !== false) {
            return 'cable';
        }
        return 'warning';
    }

    /**
     * @param mixed $value
     * @param int $limit
     * @return string
     */
    private function clip($value, $limit)
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $limit);
        }
        return substr($value, 0, $limit);
    }

    /**
     * Keep line breaks. Used for bullets and the device outline.
     *
     * @param mixed $value
     * @param int $limit
     * @return string
     */
    private function clip_block($value, $limit)
    {
        $value = str_replace(array("\r\n", "\r"), "\n", (string) $value);
        $lines = array();
        foreach (explode("\n", $value) as $line) {
            $line = trim(preg_replace('/[ \t]+/', ' ', $line));
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        $value = implode("\n", $lines);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $limit);
        }
        return substr($value, 0, $limit);
    }

    /**
     * @param mixed $value
     * @return int
     */
    private function as_bool($value)
    {
        if ($value === true || $value === 1 || $value === '1') {
            return 1;
        }
        return 0;
    }

    /**
     * @param mixed $value
     * @return int|null
     */
    private function as_int($value)
    {
        if ($value === null || $value === '' || is_bool($value)) {
            return null;
        }
        if (! is_numeric($value)) {
            return null;
        }
        return (int) $value;
    }

    /**
     * @param mixed $value
     * @param array $allowed
     * @return string
     */
    private function bucket($value, $allowed)
    {
        $value = $this->clip($value, 16);
        if (! in_array($value, $allowed, true)) {
            return 'none';
        }
        return $value;
    }
}
