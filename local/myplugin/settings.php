<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    // === Προαιρετικές ρυθμίσεις (αν θες να τις κρατήσεις, αφήνουμε τη σελίδα αλλά ΔΕΝ την καταχωρούμε δεύτερη φορά) ===
    $settings = new admin_settingpage(
        'local_myplugin_settings',
        get_string('settings:section', 'local_myplugin')
    );

    $settings->add(new admin_setting_configcheckbox(
        'local_myplugin/enablelink',
        get_string('settings:enablelink', 'local_myplugin'),
        get_string('settings:enablelink_desc', 'local_myplugin'),
        1
    ));

    // ✅ Καταχωρούμε ΜΟΝΟ το dashboard link στο admin menu
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_myplugin_dashboard',
        get_string('pluginname', 'local_myplugin'),
        new moodle_url('/local/myplugin/index.php'),
        ['local/myplugin:view', 'local/myplugin:manage']
    ));
}
