<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [

    // ===== Προβολή του plugin (όλοι οι χρήστες μπορούν να το δουν) =====
    'local/myplugin:view' => [
        'captype'      => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'user'            => CAP_ALLOW,         // Όλοι οι απλοί χρήστες
            'teacher'         => CAP_ALLOW,         // Διδάσκοντες
            'editingteacher'  => CAP_ALLOW,         // Διδάσκοντες με επεξεργασία
            'manager'         => CAP_ALLOW,         // Διαχειριστές
            'coursecreator'   => CAP_ALLOW,         // Δημιουργοί μαθημάτων
        ],
    ],

    // ===== Δικαίωμα διαχείρισης (μόνο admins & creators) =====
    'local/myplugin:manage' => [
        'riskbitmask'  => RISK_CONFIG,
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'manager'       => CAP_ALLOW,
            'coursecreator' => CAP_ALLOW,
        ],
    ],
];
