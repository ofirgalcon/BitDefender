// Custom formatters for Bitdefender listing

// Format AV enabled status with success/danger classes
var formatBitdefenderAVEnabled = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format process running status with success/danger classes
var formatBitdefenderProcessRunning = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format launch daemon status
var formatBitdefenderLaunchDaemon = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();

    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }

    cell.html(value);
}

// Format error number with success/warning/danger classes
var formatBitdefenderErrorNum = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    var numErrors = parseInt(value) || 0;
    
    if (numErrors === 0) {
        value = mr.label(value, 'success');
    } else if (numErrors <= 5) {
        value = mr.label(value, 'warning');
    } else {
        value = mr.label(value, 'danger');
    }
    
    cell.html(value);
}

// Format last signature update with success/warning/danger classes based on age
var formatBitdefenderLastSigUpdate = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    // If the value is empty or invalid, show as warning
    if (!value || value === '') {
        cell.html(mr.label(i18n.t('unknown'), 'default'));
        return;
    }
    
    // Parse the timestamp (assuming it's a Unix timestamp)
    var timestamp = parseInt(value);
    if (isNaN(timestamp)) {
        cell.html(mr.label(value, 'warning'));
        return;
    }
    
    var currentTime = Math.floor(Date.now() / 1000);
    var daysDiff = (currentTime - timestamp) / (24 * 60 * 60);
    
    // Convert timestamp to human-readable format
    var date = new Date(timestamp * 1000);
    var formattedValue = date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
    
    if (daysDiff <= 7) {
        // Less than or equal to 7 days - success
        cell.html(mr.label(formattedValue, 'success'));
    } else if (daysDiff <= 15) {
        // Between 7 and 15 days - warning
        cell.html(mr.label(formattedValue, 'warning'));
    } else if (daysDiff <= 30) {
        // Between 15 and 30 days - danger
        cell.html(mr.label(formattedValue, 'danger'));
    } else {
        // More than 30 days - danger
        cell.html(mr.label(formattedValue, 'danger'));
    }
}

// Format network extension present status with success/danger/warning classes
var formatBitdefenderNetworkExtensionPresent = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format network extension activated status with success/danger/warning classes
var formatBitdefenderNetworkExtensionActivated = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format global status with success/danger classes
var formatBitdefenderGlobalStatus = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('bitdefender.global_status_ok'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('bitdefender.global_status_issue'), 'danger');
            break;
        default:
            // Show "Not Installed" for NULL values
            value = mr.label(i18n.t('bitdefender.not_installed'), 'default');
    }
    
    cell.html(value);
}

// Format full disk access status with success/danger/warning classes
var formatBitdefenderFullDiskAccess = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format SSL certificate valid status with success/danger/warning classes
var formatBitdefenderSSLCertificate = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format traffic proxy configured status with success/danger/warning classes
var formatBitdefenderTrafficProxy = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format installation paths valid status with success/danger/warning classes
var formatBitdefenderInstallationPaths = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format macOS version compatible status with success/danger/warning classes
var formatBitdefenderMacOSVersion = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Format system extension approved status with success/danger/warning classes
var formatBitdefenderSystemExtension = function(col, row) {
    var cell = $('td:eq('+col+')', row),
        value = cell.text().trim();
    
    switch (value) {
        case '1':
            value = mr.label(i18n.t('yes'), 'success');
            break;
        case '0':
            value = mr.label(i18n.t('no'), 'danger');
            break;
        default:
            value = mr.label(i18n.t('unknown'), 'default');
    }
    
    cell.html(value);
}

// Custom filters for Bitdefender listing
var process_running_filter = function(colNumber, d){
    if(d.search.value.match(/^process_running_yes$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^process_running_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^process_running_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
    if(d.search.value.match(/^fully_healthy$/))
    {
        // For fully healthy, set process_running to 1
        d.columns[colNumber].search.value = '= 1';
        // Don't clear search value yet, let other filters handle it
    }
    if(d.search.value.match(/^issues$/))
    {
        // For issues, set process_running to not 1
        d.columns[colNumber].search.value = '!= 1';
        // Don't clear search value yet, let other filters handle it
    }
}

var error_num_filter = function(colNumber, d){
    if(d.search.value.match(/^error_num_0$/) || d.search.value.match(/^error_num_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^error_num_gt0$/) || d.search.value.match(/^error_num_yes$/))
    {
        // Keep product_version not_null (matches widget get_list installed filter)
        d.columns[colNumber].search.value = '> 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^error_num_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
    if(d.search.value.match(/^fully_healthy$/))
    {
        // For fully healthy, set error_num to 0
        d.columns[colNumber].search.value = '= 0';
        // Don't clear search value yet, let other filters handle it
    }
    if(d.search.value.match(/^issues$/))
    {
        // For issues, set error_num to > 0
        d.columns[colNumber].search.value = '> 0';
        // Don't clear search value yet, let other filters handle it
    }
}

var launch_daemon_filter = function(colNumber, d){
    if(d.search.value.match(/^launch_daemon_status_yes$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^launch_daemon_status_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^launch_daemon_status_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

var av_enabled_filter = function(colNumber, d){
    if(d.search.value.match(/^av_enabled_yes$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^av_enabled_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^av_enabled_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
    if(d.search.value.match(/^fully_healthy$/))
    {
        // For fully healthy, set av_enabled to 1
        d.columns[colNumber].search.value = '= 1';
        // Don't clear search value yet, let other filters handle it
    }
    if(d.search.value.match(/^issues$/))
    {
        // For issues, set av_enabled to not 1
        d.search.value = '';
        // Don't clear search value yet, let other filters handle it
    }
}

var last_update_filter = function(colNumber, d){
    if(d.search.value.match(/^recent_updates$/))
    {
        var currentTime = Math.floor(Date.now() / 1000);
        var sevenDaysAgo = currentTime - (7 * 24 * 60 * 60);
        d.columns[colNumber].search.value = '> ' + sevenDaysAgo;
        d.search.value = '';
    }
    if(d.search.value.match(/^outdated_updates$/))
    {
        var currentTime = Math.floor(Date.now() / 1000);
        var sevenDaysAgo = currentTime - (7 * 24 * 60 * 60);
        d.columns[colNumber].search.value = '< ' + sevenDaysAgo;
        d.search.value = '';
    }
    if(d.search.value.match(/^fully_healthy$/))
    {
        // For fully healthy, set last_update to recent
        var currentTime = Math.floor(Date.now() / 1000);
        var sevenDaysAgo = currentTime - (7 * 24 * 60 * 60);
        d.columns[colNumber].search.value = '> ' + sevenDaysAgo;
        d.search.value = '';
    }
    if(d.search.value.match(/^issues$/))
    {
        // For issues, set last_update to outdated
        var currentTime = Math.floor(Date.now() / 1000);
        var sevenDaysAgo = currentTime - (7 * 24 * 60 * 60);
        d.columns[colNumber].search.value = '< ' + sevenDaysAgo;
        d.search.value = '';
    }
}

// Network Extension Present filter
// Widget buckets: absent (present=0), present (present=1 AND activated=0), activated (activated=1)
// Column searches are OR'd — put AND extras in one column search value.
var network_extension_present_filter = function(colNumber, d){
    if(d.search.value.match(/^network_extension_absent$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^network_extension_present$/))
    {
        d.columns[colNumber].search.value = '= 1 AND bitdefender.network_extension_activated = 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^network_extension_present_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

// Network Extension Activated filter
var network_extension_activated_filter = function(colNumber, d){
    if(d.search.value.match(/^network_extension_activated$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^network_extension_activated_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}



// Global Status filter
var global_status_filter = function(colNumber, d){
    if(d.search.value.match(/^global_status_ok$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^global_status_issue$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^global_status_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

// Full Disk Access filter
var full_disk_access_filter = function(colNumber, d){
    if(d.search.value.match(/^full_disk_access_granted_yes$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^full_disk_access_granted_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^full_disk_access_granted_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

// SSL Certificate filter
var ssl_certificate_filter = function(colNumber, d){
    if(d.search.value.match(/^ssl_certificate_valid_yes$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^ssl_certificate_valid_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^ssl_certificate_valid_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

// Traffic Proxy filter
var traffic_proxy_filter = function(colNumber, d){
    if(d.search.value.match(/^traffic_proxy_configured_yes$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^traffic_proxy_configured_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^traffic_proxy_configured_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

// Installation Paths filter
var installation_paths_filter = function(colNumber, d){
    if(d.search.value.match(/^installation_paths_valid$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^installation_paths_invalid$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^installation_paths_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

// macOS Version filter
var macos_version_filter = function(colNumber, d){
    if(d.search.value.match(/^macos_version_compatible_yes$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^macos_version_compatible_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^macos_version_compatible_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

// System Extension filter
var system_extension_filter = function(colNumber, d){
    if(d.search.value.match(/^system_extension_approved_yes$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^system_extension_approved_no$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^system_extension_approved_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

// Handle complex filters by setting multiple column conditions
$(document).ready(function() {
    var hash = window.location.hash.substring(1);
    if(hash && ['fully_healthy', 'unknown', 'issues'].includes(hash)) {
        // Set the search value to trigger the complex filter
        setTimeout(function() {
            var searchInput = $('.dataTables_filter input');
            if(searchInput.length > 0) {
                searchInput.val(hash);
                searchInput.trigger('keyup');
            }
        }, 1000);
    }
}); 