<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Extend the navigation for the local_myplugin plugin.
 *
 * @param global_navigation $root
 */
function local_myplugin_extend_navigation(global_navigation $root) {
    if (isloggedin() && !isguestuser()) {
        $node = navigation_node::create(
            get_string('pluginname', 'local_myplugin'),
            new moodle_url('/local/myplugin/index.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_myplugin',
            new pix_icon('i/settings', '')
        );
        $root->add_node($node);
    }
}
