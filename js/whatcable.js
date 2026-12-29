/** Display WhatCable port ids: Port-USB-C@3 → USB-C 3; MagSafe 3@1 → MagSafe */
function formatWhatcablePortName(name) {
    var cleaned = String(name || '')
        .replace(/Port-/g, '')
        .replace(/@/g, ' ');
    if (/^MagSafe\b/i.test(cleaned)) {
        return 'MagSafe';
    }
    return cleaned;
}

var formatWhatcablePort = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row);
    col.text(formatWhatcablePortName(col.text()));
}

var formatWhatcableYesNo = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    if (colvar === '1') {
        col.html('<span class="label label-success">'+i18n.t('yes')+'</span>');
    } else if (colvar === '0') {
        col.html('<span class="label label-default">'+i18n.t('no')+'</span>');
    }
}

var formatWhatcableWatts = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text().trim();
    if (colvar && colvar !== 'null') {
        col.text(colvar + ' W');
    }
}

function whatcableLabel(prefix, code) {
    if (!code || code === 'null') {
        return '';
    }
    var key = 'whatcable.' + prefix + code;
    var translated = i18n.t(key);
    return translated === key ? code : translated;
}

function whatcableBadge(col, prefix, classes) {
    var code = col.text().trim();
    var label = whatcableLabel(prefix, code);
    if (!label) {
        col.text('');
        return;
    }
    var css = classes[code] || 'default';
    col.html('<span class="label label-' + css + '">' + $('<div>').text(label).html() + '</span>');
}

var formatWhatcableStatus = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row);
    var label = whatcableLabel('status_', col.text().trim());
    col.text(label);
}

var formatWhatcableTrust = function(colNumber, row){
    whatcableBadge($('td:eq('+colNumber+')', row), 'trust_', {
        red: 'danger',
        amber: 'warning',
        green: 'success',
        none: 'default'
    });
}

var formatWhatcableVerdict = function(colNumber, row){
    whatcableBadge($('td:eq('+colNumber+')', row), 'verdict_', {
        cable: 'danger',
        warning: 'warning',
        fine: 'success',
        device: 'info',
        none: 'default'
    });
}

var formatWhatcableDisplayVerdict = function(colNumber, row){
    whatcableBadge($('td:eq('+colNumber+')', row), 'display_verdict_', {
        cable: 'danger',
        warning: 'warning',
        fine: 'success',
        settings: 'info',
        unknown: 'info',
        none: 'default'
    });
}

var formatWhatcableChargingVerdict = function(colNumber, row){
    whatcableBadge($('td:eq('+colNumber+')', row), 'charging_verdict_', {
        cable: 'danger',
        other: 'warning',
        none: 'default'
    });
}

var formatWhatcableTool = function(colNumber, row){
    whatcableBadge($('td:eq('+colNumber+')', row), 'tool_', {
        not_installed: 'danger',
        error: 'warning',
        ok: 'success'
    });
}

function whatcableExactFilter(colNumber, d, prefix, codes) {
    var i;
    for (i = 0; i < codes.length; i++) {
        if (d.search.value === prefix + codes[i]) {
            d.columns[colNumber].search.value = codes[i];
            d.search.value = '';
            return;
        }
    }
}

var whatcable_trust_filter = function(colNumber, d){
    whatcableExactFilter(colNumber, d, 'trust_', ['red', 'amber', 'green', 'none']);
}

var whatcable_verdict_filter = function(colNumber, d){
    whatcableExactFilter(colNumber, d, 'verdict_', ['cable', 'warning', 'fine', 'device', 'none']);
}

var whatcable_display_filter = function(colNumber, d){
    whatcableExactFilter(colNumber, d, 'display_', ['cable', 'warning', 'fine', 'settings', 'unknown', 'none']);
}

var whatcable_charging_filter = function(colNumber, d){
    whatcableExactFilter(colNumber, d, 'charging_', ['cable', 'other', 'none']);
}

var whatcable_tool_filter = function(colNumber, d){
    whatcableExactFilter(colNumber, d, 'tool_', ['not_installed', 'error', 'ok']);
}

$(document).on('appReady', function() {
    setTimeout(function() {
        var oTable = $('.table').DataTable();
        if (oTable && window.location.hash.substring(1)) {
            oTable.fnFilter(decodeURIComponent(window.location.hash.substring(1)));
        }
    }, 200);
});
