<div id="bitdefender-tab"></div>
<div id="lister" style="font-size: large; float: right;">
    <a href="/show/listing/bitdefender/bitdefender" title="List">
        <i class="btn btn-default tab-btn fa fa-list-alt"></i>
    </a>
</div>
<div id="report_btn" style="font-size: large; float: right;">
    <a href="/show/report/bitdefender/bitdefender" title="Report">
        <i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
    </a>
</div>
<h2><?php
$bitdefender_mask = '/local/bitdefender_logo_sq.svg';
$bitdefender_svg = (defined('PUBLIC_ROOT') ? PUBLIC_ROOT : '') . ltrim($bitdefender_mask, '/');
if (function_exists('module_icon_html') && $bitdefender_svg !== '' && is_readable($bitdefender_svg)) {
    echo module_icon_html('mr-bitdefender-icon', $bitdefender_mask) . ' ';
}
?><span data-i18n="bitdefender.title"></span></h2>
<div id="bitdefender-msg" data-i18n="listing.loading" class="col-lg-12 text-center"></div>

<table id="bitdefender-tab-table" style="max-width:475px;"><tbody></tbody></table>

<script>
$(document).on('appReady', function(){
    $.getJSON(appUrl + '/module/bitdefender/get_data/' + serialNumber, function(data){
        var table = $('#bitdefender-tab-table');

        if (!data || !data.length) {
            $('#bitdefender-msg').text(i18n.t('no_data'));
            $('#bitdefender-cnt').empty().hide()
                .removeClass('alert-success alert-warning alert-danger alert-info')
                .removeAttr('data-mr-badge-pending')
                .attr('data-mr-badge-from-tab', '1');
            return;
        }
        $('#bitdefender-msg').text('');

        // Show-menu: hide when not installed; else overall global_status (OK / ! / ?).
        var d0 = data[0];
        var bdVersion = (d0.product_version || '').toString().trim();
        var bdGlobal = d0.global_status;
        var $bdBadge = $('#bitdefender-cnt')
            .removeClass('alert-success alert-warning alert-danger alert-info')
            .removeAttr('data-mr-badge-pending')
            .attr('data-mr-badge-from-tab', '1');
        if (!bdVersion) {
            // Not installed — hide badge and do not render sparse collector rows.
            $bdBadge.empty().hide();
            $('#bitdefender-msg').text(i18n.t('bitdefender.not_installed'));
            table.find('tbody').empty();
            return;
        }
        // Match PHP globalStatusBadge: 1/true/'True' → OK; 0/false/'False' → !; else ?.
        var bdGlobalN = (bdGlobal === true || bdGlobal === 'True' || bdGlobal === 'true') ? 1
            : (bdGlobal === false || bdGlobal === 'False' || bdGlobal === 'false') ? 0
            : parseInt(bdGlobal, 10);
        if (bdGlobal === null || bdGlobal === undefined || bdGlobal === '' || isNaN(bdGlobalN)) {
            $bdBadge.text('?').addClass('alert-warning').css('display', '');
        } else if (bdGlobalN === 1) {
            $bdBadge.text('OK').addClass('alert-success').css('display', '');
        } else if (bdGlobalN === 0) {
            $bdBadge.text('!').addClass('alert-danger').css('display', '');
        } else {
            $bdBadge.text('?').addClass('alert-warning').css('display', '');
        }

        var boolLabel = function(val) {
            if (val === null || val === undefined || val === '') {
                return '<span class="label label-default">' + i18n.t('unknown') + '</span>';
            }
            // Match global_status / PHP isTruthyFlag — not bare Number() ('true' → NaN → No).
            if (val === true || val === 'True' || val === 'true' || Number(val) === 1) {
                return '<span class="label label-success">' + i18n.t('yes') + '</span>';
            }
            if (val === false || val === 'False' || val === 'false' || Number(val) === 0) {
                return '<span class="label label-danger">' + i18n.t('no') + '</span>';
            }
            return '<span class="label label-default">' + i18n.t('unknown') + '</span>';
        };

        var boolKeys = {
            av_enabled: true,
            process_running: true,
            launch_daemon_status: true,
            network_extension_present: true,
            network_extension_activated: true,
            full_disk_access_granted: true,
            ssl_certificate_valid: true,
            traffic_proxy_configured: true,
            installation_paths_valid: true,
            macos_version_compatible: true,
            system_extension_approved: true
        };

        $.each(data, function(i, d){
            if (d.global_status !== undefined) {
                var globalStatusColumnName = i18n.t('bitdefender.column.global_status');
                if (globalStatusColumnName === 'bitdefender.column.global_status') {
                    globalStatusColumnName = 'Global Status';
                }
                var globalStatusTh = $('<th>').text(globalStatusColumnName);
                var globalStatusTd;
                if (d.global_status !== null && d.global_status !== '') {
                    var gRaw = d.global_status;
                    var intVal = (gRaw === true || gRaw === 'True' || gRaw === 'true') ? 1
                        : (gRaw === false || gRaw === 'False' || gRaw === 'false') ? 0
                        : parseInt(gRaw, 10);
                    var label;
                    if (intVal === 1) {
                        label = '<span class="label label-success">' + i18n.t('bitdefender.global_status_ok') + '</span>';
                    } else if (intVal === 0) {
                        label = '<span class="label label-danger">' + i18n.t('bitdefender.global_status_issue') + '</span>';
                    } else {
                        label = '<span class="label label-default">' + i18n.t('unknown') + '</span>';
                    }
                    globalStatusTd = $('<td>').html(label);
                } else {
                    // Installed path only reaches here (early return when !bdVersion).
                    globalStatusTd = $('<td>').html(
                        '<span class="label label-default">' + i18n.t('unknown') + '</span>'
                    );
                }
                table.append($('<tr>').append(globalStatusTh, globalStatusTd));
            }

            for (var key in d) {
                if (!Object.prototype.hasOwnProperty.call(d, key)) {
                    continue;
                }
                if (key === 'id' || key === 'serial_number' || key === 'global_status') {
                    continue;
                }

                var val = d[key];
                var columnName = i18n.t('bitdefender.column.' + key);
                if (columnName === 'bitdefender.column.' + key) {
                    columnName = key.replace(/_/g, ' ').replace(/\b\w/g, function(l){ return l.toUpperCase(); });
                }

                var th = $('<th>').text(columnName);
                var td;

                if (key === 'last_update') {
                    if (!val || val === '0') {
                        td = $('<td>').html('<span class="label label-default">' + i18n.t('unknown') + '</span>');
                    } else {
                        td = $('<td>').text(moment.unix(val).fromNow());
                    }
                } else if (key === 'error_num') {
                    if (val === null || val === undefined || val === '') {
                        td = $('<td>').html('<span class="label label-default">' + i18n.t('unknown') + '</span>');
                    } else {
                        var numErrors = parseInt(val, 10) || 0;
                        var labelClass = 'label-success';
                        if (numErrors > 0 && numErrors <= 5) {
                            labelClass = 'label-warning';
                        } else if (numErrors > 5) {
                            labelClass = 'label-danger';
                        }
                        td = $('<td>').append(
                            $('<span>').addClass('label ' + labelClass).text(String(numErrors))
                        );
                    }
                } else if (boolKeys[key]) {
                    td = $('<td>').html(boolLabel(val));
                } else {
                    td = $('<td>').text(val === null || val === undefined ? '' : val);
                }
                table.append($('<tr>').append(th, td));
            }
        });
    }).fail(function(){
        $('#bitdefender-msg').text(i18n.t('error.loading'));
        // Fail ≠ not installed: keep ? so transient errors don't wipe a good prefetch to blank.
        $('#bitdefender-cnt')
            .text('?')
            .removeClass('alert-success alert-warning alert-danger alert-info')
            .addClass('alert-warning')
            .removeAttr('data-mr-badge-pending data-mr-badge-from-tab')
            
            .css('display', '');
    });
});
</script>
