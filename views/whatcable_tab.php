<div id="whatcable-tab"></div>
<style>
#whatcable-content table.whatcable-port {
    width: 100%;
    table-layout: fixed;
}
#whatcable-content table.whatcable-port th,
#whatcable-content table.whatcable-port td {
    vertical-align: top;
}
#whatcable-content table.whatcable-port th {
    width: 200px;
}
#whatcable-content .nav-tabs > li > a {
    cursor: pointer;
    user-select: none;
}
#whatcable-details-pop {
    position: fixed;
    z-index: 1060;
    width: min(420px, calc(100vw - 24px));
    max-height: min(70vh, 520px);
    overflow: auto;
    padding: 0;
}
#whatcable-details-pop .whatcable-pop-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 8px 12px;
    border-bottom: 1px solid rgba(0,0,0,.1);
    position: sticky;
    top: 0;
    z-index: 1;
    background: inherit;
}
#whatcable-details-pop .whatcable-pop-title {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.3;
}
#whatcable-details-pop .whatcable-pop-body {
    padding: 10px 12px 12px;
}
#whatcable-details-pop .whatcable-pop-body ul {
    margin: 0 0 0 1.15em;
    padding: 0;
}
#whatcable-details-pop .whatcable-pop-body li {
    margin: 2px 0;
}
#whatcable-details-pop .whatcable-pop-body .whatcable-pop-h {
    list-style: none;
    margin: 10px 0 4px -1.15em;
    font-weight: 600;
}
#whatcable-details-pop .whatcable-pop-body .whatcable-pop-h:first-child {
    margin-top: 0;
}
#whatcable-details-pop .close {
    float: none;
    opacity: .6;
}
</style>

<div id="lister" style="font-size: large; float: right;">
    <a href="/show/listing/whatcable/whatcable" title="List">
        <i class="btn btn-default tab-btn fa fa-list-alt"></i>
    </a>
</div>
<div id="report_btn" style="font-size: large; float: right;">
    <a href="/show/report/whatcable/whatcable_report" title="Report">
        <i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
    </a>
</div>
<h2><i class="fa fa-plug"></i> <span data-i18n="whatcable.whatcable"></span></h2>
<div id="whatcable-msg" data-i18n="listing.loading" class="col-lg-12 text-center"></div>
<div id="whatcable-content"></div>

<script>
$(document).on('appReady', function(){
    // Hide shell while loading; claim from-tab only on a definitive badge result.
    $('#whatcable-cnt').empty().hide()
        .removeClass('alert-success alert-warning alert-danger alert-info')
        .removeAttr('title data-mr-badge-pending data-mr-badge-from-tab');

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function label(prefix, code) {
        if (!code) {
            return '';
        }
        var key = 'whatcable.' + prefix + code;
        var translated = i18n.t(key);
        return translated === key ? code : translated;
    }

    function row(title, value) {
        if (value == null || value === '') {
            return '';
        }
        return '<tr><th>' + esc(title) + '</th><td>' + value + '</td></tr>';
    }

    function setIssueBadge(count, alertClass) {
        var badge = $('#whatcable-cnt')
            .removeClass('alert-success alert-warning alert-danger alert-info')
            .removeAttr('data-mr-badge-pending')
            .attr('data-mr-badge-from-tab', '1');
        if (count > 0) {
            badge.text(count)
                .addClass(alertClass || 'alert-warning')
                .attr('title', i18n.t('whatcable.issue_badge'))
                .css('display', '');
        } else {
            badge.empty().hide().removeAttr('title');
        }
    }

    function portIssue(port) {
        if (!port.port_name) {
            return false;
        }
        return port.trust_tier === 'red' || port.trust_tier === 'amber' ||
            port.data_verdict === 'cable' || port.data_verdict === 'warning' ||
            port.display_verdict === 'cable' || port.display_verdict === 'warning' ||
            port.charging_verdict === 'cable' || port.charging_verdict === 'other';
    }

    function splitProseLines(value) {
        var text = String(value == null ? '' : value).replace(/\r\n|\r/g, '\n').trim();
        if (!text) {
            return [];
        }
        if (text.indexOf('\n') >= 0) {
            return text.split('\n');
        }
        // Sentence-split single paragraphs for display_detail-style prose.
        var parts = text.match(/[^.!?]+[.!?]+(?:\s+|$)|[^.!?]+$/g);
        return parts && parts.length ? parts : [text];
    }

    function stripBulletMarker(line) {
        return String(line).replace(/^[•\-\*–]\s+/, '').trim();
    }

    function isBulletMarked(line) {
        return /^[•\-\*–]\s+/.test(String(line));
    }

    function isSectionHeader(line, hasExplicitBullets) {
        if (hasExplicitBullets) {
            return !isBulletMarked(line);
        }
        // Flat cards (no •): treat "What …" source headers as section titles.
        return /^(What |How |Why )/i.test(String(line).trim());
    }

    /** Bulleted list; optional section headers (WhatCable details / display detail). */
    function bulletsHtml(value) {
        var items = splitProseLines(value);
        var cleaned = [];
        var i;
        for (i = 0; i < items.length; i++) {
            var raw = String(items[i]).trim();
            if (raw) {
                cleaned.push(raw);
            }
        }
        if (!cleaned.length) {
            return '';
        }
        var hasExplicitBullets = false;
        for (i = 0; i < cleaned.length; i++) {
            if (isBulletMarked(cleaned[i])) {
                hasExplicitBullets = true;
                break;
            }
        }
        var lis = '';
        for (i = 0; i < cleaned.length; i++) {
            var line = cleaned[i];
            if (isSectionHeader(line, hasExplicitBullets)) {
                lis += '<li class="whatcable-pop-h">' + esc(stripBulletMarker(line)) + '</li>';
            } else {
                lis += '<li>' + esc(stripBulletMarker(line)) + '</li>';
            }
        }
        return '<ul>' + lis + '</ul>';
    }

    function hideDetailsPop() {
        $(document).off('.whatcablePop');
        $('#whatcable-details-pop').remove();
    }

    function placeDetailsPop($pop, clientX, clientY) {
        var margin = 12;
        var vw = window.innerWidth || document.documentElement.clientWidth;
        var vh = window.innerHeight || document.documentElement.clientHeight;
        // Prefer just below/right of the click; measure after paint.
        var w = $pop.outerWidth();
        var h = $pop.outerHeight();
        var left = clientX + 8;
        var top = clientY + 8;
        if (left + w > vw - margin) {
            left = Math.max(margin, clientX - w - 8);
        }
        if (top + h > vh - margin) {
            top = Math.max(margin, clientY - h - 8);
        }
        left = Math.min(Math.max(margin, left), Math.max(margin, vw - w - margin));
        top = Math.min(Math.max(margin, top), Math.max(margin, vh - h - margin));
        $pop.css({ left: left + 'px', top: top + 'px' });
    }

    /** Display WhatCable port ids: Port-USB-C@3 → USB-C 3; MagSafe 3@1 → MagSafe */
    function displayPortName(name) {
        var cleaned = String(name || '')
            .replace(/Port-/g, '')
            .replace(/@/g, ' ');
        if (/^MagSafe\b/i.test(cleaned)) {
            return 'MagSafe';
        }
        return cleaned;
    }

    function portTitle(baseKey, portName) {
        var title = i18n.t(baseKey);
        if (portName) {
            title += ' — ' + displayPortName(portName);
        }
        return title;
    }

    function showNearCursor(title, bodyHtml, clientX, clientY) {
        hideDetailsPop();
        var $pop = $(
            '<div id="whatcable-details-pop" class="modal-content" role="dialog" aria-modal="true">' +
                '<div class="whatcable-pop-header">' +
                    '<h4 class="whatcable-pop-title"></h4>' +
                    '<button type="button" class="close" aria-label="Close"><span aria-hidden="true">&times;</span></button>' +
                '</div>' +
                '<div class="whatcable-pop-body"></div>' +
            '</div>'
        );
        $pop.find('.whatcable-pop-title').text(title);
        $pop.find('.whatcable-pop-body').html(bodyHtml);
        $pop.find('.close').on('click', function(e){
            e.preventDefault();
            hideDetailsPop();
        });
        $('body').append($pop);
        placeDetailsPop($pop, clientX, clientY);

        // Defer outside-click so the opening click does not dismiss immediately.
        setTimeout(function(){
            $(document).on('mousedown.whatcablePop', function(ev){
                if (!$(ev.target).closest('#whatcable-details-pop, .whatcable-pop-btn').length) {
                    hideDetailsPop();
                }
            });
            $(document).on('keydown.whatcablePop', function(ev){
                if (ev.key === 'Escape' || ev.keyCode === 27) {
                    hideDetailsPop();
                }
            });
            $(window).on('resize.whatcablePop scroll.whatcablePop', function(){
                hideDetailsPop();
            });
        }, 0);
    }

    function popButtonRow(label, btnClass, portIndex, btnLabel, hint) {
        return '<tr><th>' + esc(label) + '</th><td>' +
            '<button type="button" class="btn btn-default btn-xs whatcable-pop-btn ' + btnClass + '" data-port-index="' + portIndex + '"' +
            ' data-toggle="tooltip" data-placement="top" title="' + esc(hint) + '">' +
            '<i class="fa fa-list"></i> ' + esc(btnLabel) +
            '</button></td></tr>';
    }

    function preRow(title, value) {
        if (!value) {
            return row(title, '');
        }
        return '<tr><th>' + esc(title) + '</th><td style="white-space:pre-wrap">' + esc(value) + '</td></tr>';
    }

    function trustHtml(code) {
        var css = {
            red: 'label-danger',
            amber: 'label-warning',
            green: 'label-success',
            none: 'label-default'
        };
        if (!code || !css[code]) {
            return '';
        }
        return '<span class="label ' + css[code] + '">' + esc(label('trust_', code)) + '</span>';
    }

    function verdictHtml(code) {
        var css = {
            cable: 'label-danger',
            warning: 'label-warning',
            fine: 'label-success',
            device: 'label-info'
        };
        if (!code || code === 'none' || !css[code]) {
            return '';
        }
        return '<span class="label ' + css[code] + '">' + esc(label('verdict_', code)) + '</span>';
    }

    function displayVerdictHtml(code) {
        var css = {
            cable: 'label-danger',
            warning: 'label-warning',
            fine: 'label-success',
            settings: 'label-info',
            unknown: 'label-info'
        };
        if (!code || code === 'none' || !css[code]) {
            return '';
        }
        return '<span class="label ' + css[code] + '">' + esc(label('display_verdict_', code)) + '</span>';
    }

    function assessmentLabel(code) {
        if (!code) {
            return '';
        }
        return label('assessment_', code) || code;
    }

    function chargingVerdictHtml(code) {
        var css = {
            cable: 'label-danger',
            other: 'label-warning'
        };
        if (!code || code === 'none' || !css[code]) {
            return '';
        }
        return '<span class="label ' + css[code] + '">' + esc(label('charging_verdict_', code)) + '</span>';
    }

    $.getJSON(appUrl + '/module/whatcable/get_tab_data/' + serialNumber, function(data){
        if (!data || data.error || !data.length) {
            $('#whatcable-msg').text(i18n.t('no_data'));
            setIssueBadge(0);
            return;
        }

        $('#whatcable-msg').text('');
        var first = data[0];
        if (first.tool_status && first.tool_status !== 'ok') {
            var message = label('tool_', first.tool_status);
            if (first.error_detail) {
                message = message + ': ' + first.error_detail;
            }
            $('#whatcable-msg').text(message);
            setIssueBadge(first.tool_status === 'error' ? 1 : 0, 'alert-danger');
            return;
        }

        var ports = [];
        var issues = 0;
        var hasRed = false;
        var activeIndex = 0;
        var activeRank = 0;
        $.each(data, function(i, port){
            if (!port.port_name) {
                return;
            }
            if (portIssue(port)) {
                issues++;
                if (port.trust_tier === 'red' || port.data_verdict === 'cable' ||
                    port.display_verdict === 'cable' || port.charging_verdict === 'cable') {
                    hasRed = true;
                }
            }
            var rank = 0;
            if (port.data_verdict === 'cable' || port.display_verdict === 'cable' ||
                port.charging_verdict === 'cable') {
                rank = 4;
            } else if (port.data_verdict === 'warning' || port.display_verdict === 'warning' ||
                port.charging_verdict === 'other') {
                rank = 3;
            } else if (port.trust_tier === 'red') {
                rank = 2;
            } else if (port.trust_tier === 'amber') {
                rank = 1;
            }
            if (rank > activeRank) {
                activeRank = rank;
                activeIndex = ports.length;
            }
            ports.push(port);
        });

        var tabs = '';
        var panes = '';
        $.each(ports, function(i, port){
            var paneId = 'whatcable-port-' + i;
            var active = i === activeIndex ? ' active' : '';
            var paneClass = i === activeIndex ? 'tab-pane fade in active' : 'tab-pane fade';
            var badge = '';
            if (String(port.connection_active) !== '1' || port.status === 'empty') {
                badge = ' <span class="label label-default">' + esc(i18n.t('whatcable.tab_empty')) + '</span>';
            } else {
                var verdict = verdictHtml(port.data_verdict);
                if (verdict) {
                    badge = ' ' + verdict;
                }
            }
            var tabName = displayPortName(port.port_name);
            var icon = '';
            if (/magsafe/i.test(tabName)) {
                icon = 'fa-magnet';
            } else if (port.status === 'thunderboltCable' || port.thunderbolt_peer || /(^|,\s*)CIO(,|$)/.test(String(port.transports || ''))) {
                icon = 'fa-bolt';
            } else if (/usb/i.test(tabName)) {
                icon = 'fa-plug';
            }
            var iconHtml = icon ? '<i class="fa ' + icon + '"></i> ' : '';
            tabs += '<li class="' + active + '"><a data-toggle="tab" data-target="#' + paneId + '">' + iconHtml + esc(tabName) + badge + '</a></li>';

            var watts = port.cable_watts == null || port.cable_watts === '' ? '' : esc(port.cable_watts) + ' W';
            var certified = port.cable_certified == null || port.cable_certified === '' ? '' :
                (String(port.cable_certified) === '1' ? esc(i18n.t('yes')) : esc(i18n.t('no')));
            var connected = String(port.connection_active) === '1' ? esc(i18n.t('yes')) : esc(i18n.t('no'));
            var rows = '';
            rows += row(i18n.t('whatcable.data_verdict'), verdictHtml(port.data_verdict));
            rows += row(i18n.t('whatcable.data_summary'), esc(port.data_summary));
            if (port.data_detail) {
                rows += popButtonRow(
                    i18n.t('whatcable.data_detail'),
                    'whatcable-data-detail-btn',
                    i,
                    i18n.t('whatcable.view_data_detail'),
                    i18n.t('whatcable.data_detail_hint')
                );
            }
            if (String(port.connection_active) === '1') {
                rows += row(i18n.t('whatcable.trust_tier'), trustHtml(port.trust_tier));
            }
            rows += row(i18n.t('whatcable.cable_speed'), esc(port.cable_speed));
            rows += row(i18n.t('whatcable.cable_watts'), watts);
            rows += row(i18n.t('whatcable.cable_current'), esc(port.cable_current));
            rows += row(i18n.t('whatcable.cable_vendor'), esc(port.cable_vendor));
            rows += row(i18n.t('whatcable.cable_type'), esc(port.cable_type));
            rows += row(i18n.t('whatcable.cable_plug_type'), esc(port.cable_plug_type));
            rows += row(i18n.t('whatcable.cable_type_source'), esc(port.cable_type_source));
            rows += row(i18n.t('whatcable.cable_certified'), certified);
            rows += row(i18n.t('whatcable.live_link'), esc(port.live_link));
            rows += preRow(i18n.t('whatcable.cio_raw'), port.cio_raw);
            rows += row(i18n.t('whatcable.charging_verdict'), chargingVerdictHtml(port.charging_verdict));
            rows += row(i18n.t('whatcable.charging_bottleneck'), esc(label('bottleneck_', port.charging_bottleneck)));
            rows += row(i18n.t('whatcable.charging_summary'), esc(port.charging_summary));
            rows += row(i18n.t('whatcable.charging_detail'), esc(port.charging_detail));
            var chargerRated = port.charger_rated_w == null || port.charger_rated_w === '' ? '' : esc(port.charger_rated_w) + ' W';
            var offeredW = port.offered_w == null || port.offered_w === '' ? '' : esc(port.offered_w) + ' W';
            rows += row(i18n.t('whatcable.charger_rated_w'), chargerRated);
            rows += row(i18n.t('whatcable.offered_w'), offeredW);
            rows += row(i18n.t('whatcable.power_contract'), esc(port.power_contract));
            var adapterWatts = port.adapter_watts == null || port.adapter_watts === '' ? '' : esc(port.adapter_watts) + ' W';
            rows += row(i18n.t('whatcable.adapter_name'), esc(port.adapter_name));
            rows += row(i18n.t('whatcable.adapter_watts'), adapterWatts);
            rows += row(i18n.t('whatcable.adapter_source'), esc(port.adapter_source));
            rows += row(i18n.t('whatcable.connection_active'), connected);
            rows += row(i18n.t('whatcable.status'), esc(label('status_', port.status)));
            rows += row(i18n.t('whatcable.headline'), esc(port.headline));
            rows += row(i18n.t('whatcable.subtitle'), esc(displayPortName(port.subtitle)));
            rows += row(i18n.t('whatcable.thunderbolt_peer'), esc(port.thunderbolt_peer));
            rows += preRow(i18n.t('whatcable.tunnels'), port.tunnels);
            rows += row(i18n.t('whatcable.device_kind'), esc(port.device_kind));
            rows += row(i18n.t('whatcable.device_vendor'), esc(port.device_vendor));
            rows += row(i18n.t('whatcable.display_verdict'), displayVerdictHtml(port.display_verdict));
            rows += row(i18n.t('whatcable.display_bottleneck'), esc(label('bottleneck_', port.display_bottleneck)));
            rows += row(i18n.t('whatcable.display_name'), esc(port.display_name));
            rows += row(i18n.t('whatcable.display_mode'), esc(port.display_mode));
            rows += row(i18n.t('whatcable.display_summary'), esc(port.display_summary));
            if (port.display_detail) {
                rows += popButtonRow(
                    i18n.t('whatcable.display_detail'),
                    'whatcable-display-detail-btn',
                    i,
                    i18n.t('whatcable.view_display_detail'),
                    i18n.t('whatcable.display_detail_hint')
                );
            }
            rows += row(i18n.t('whatcable.display_cable_assessment'), esc(assessmentLabel(port.display_cable_assessment)));
            rows += row(i18n.t('whatcable.transports'), esc(port.transports));
            rows += preRow(i18n.t('whatcable.connected_devices'), port.connected_devices);
            rows += preRow(i18n.t('whatcable.accessory_access'), port.accessory_access);
            if (port.bullets) {
                rows += popButtonRow(
                    i18n.t('whatcable.bullets'),
                    'whatcable-details-btn',
                    i,
                    i18n.t('whatcable.view_details'),
                    i18n.t('whatcable.details_hint')
                );
            }
            panes += '<div id="' + paneId + '" class="' + paneClass + '">';
            panes += '<table class="table table-striped table-condensed whatcable-port"><colgroup><col><col></colgroup><tbody>' + rows + '</tbody></table>';
            panes += '</div>';
        });

        var html = '';
        if (tabs) {
            html += '<ul class="nav nav-tabs">' + tabs + '</ul>';
            html += '<div class="tab-content" style="margin-top: 15px;">' + panes + '</div>';
        }
        if (first.tool_version) {
            html += '<p class="text-muted small">' + esc(i18n.t('whatcable.tool_version')) + ': ' + esc(first.tool_version) + '</p>';
        }

        setIssueBadge(issues, hasRed ? 'alert-danger' : 'alert-warning');
        if (!ports.length) {
            $('#whatcable-msg').text(i18n.t('whatcable.no_ports'));
            return;
        }
        $('#whatcable-content').html(html);
        $('#whatcable-content').data('whatcable-ports', ports);
        $('#whatcable-content .nav-tabs a').on('click', function(e){
            e.preventDefault();
            $(this).tab('show');
            if (window.history && window.history.pushState) {
                window.history.pushState(null, null, '#tab_whatcable-tab');
            }
        });
        function portFromBtn($btn) {
            var idx = parseInt($btn.attr('data-port-index'), 10);
            var portList = $('#whatcable-content').data('whatcable-ports') || [];
            return portList[idx];
        }
        function hideBtnTooltip($btn) {
            try {
                $btn.tooltip('hide');
            } catch (err) { /* ignore */ }
            // Bootstrap 3 can leave the tip in <body>; clear any lingering ones.
            $('.tooltip').remove();
        }
        $('#whatcable-content .whatcable-details-btn').on('click', function(e){
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            hideBtnTooltip($btn);
            var port = portFromBtn($btn);
            if (port && port.bullets) {
                showNearCursor(
                    portTitle('whatcable.view_details', port.port_name),
                    bulletsHtml(port.bullets),
                    e.clientX,
                    e.clientY
                );
            }
        });
        $('#whatcable-content .whatcable-display-detail-btn').on('click', function(e){
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            hideBtnTooltip($btn);
            var port = portFromBtn($btn);
            if (port && port.display_detail) {
                showNearCursor(
                    portTitle('whatcable.view_display_detail', port.port_name),
                    bulletsHtml(port.display_detail),
                    e.clientX,
                    e.clientY
                );
            }
        });
        $('#whatcable-content .whatcable-data-detail-btn').on('click', function(e){
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            hideBtnTooltip($btn);
            var port = portFromBtn($btn);
            if (port && port.data_detail) {
                showNearCursor(
                    portTitle('whatcable.view_data_detail', port.port_name),
                    bulletsHtml(port.data_detail),
                    e.clientX,
                    e.clientY
                );
            }
        });
        $('#whatcable-content [data-toggle="tooltip"]').tooltip({
            placement: 'top',
            container: 'body',
            trigger: 'hover'
        });
    }).fail(function() {
        $('#whatcable-msg').text(i18n.t('error.loading'));
        // Fail ≠ zero issues: show ? so transient errors don't wipe a good prefetch.
        $('#whatcable-cnt')
            .text('?')
            .removeClass('alert-success alert-warning alert-danger alert-info')
            .addClass('alert-warning')
            .removeAttr('title data-mr-badge-pending data-mr-badge-from-tab')
            .css('display', '');
    });
});
</script>
