<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/customreports:view' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype'     => 'read',
        'contextlevel'=> CONTEXT_SYSTEM,
        'archetypes'  => [
            'manager'         => CAP_ALLOW,
            'editingteacher'  => CAP_ALLOW,
            'teacher'         => CAP_ALLOW
        ]
    ]
];
