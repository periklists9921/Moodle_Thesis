<?php
require_once(__DIR__ . '/../../config.php');
require_login();

$context = context_system::instance();
require_capability('local/customreports:view', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/customreports/index.php'));
$PAGE->set_title('Custom Reports');
$PAGE->set_heading('');
$PAGE->set_pagelayout('standard');
$PAGE->requires->css('/local/customreports/styles.css');

echo $OUTPUT->header();

echo '<div class="plugin-wrapper">';
echo '<h2 class="plugin-title">📊 Custom Reports</h2>';
echo '<p class="plugin-subtitle">View reports</p>';

/* === Κουμπί επιστροφής στο Custom Dashboard === */
global $CFG;
$backurl = new moodle_url($CFG->wwwroot . '/local/myplugin/index.php');
echo html_writer::link($backurl, '⬅ Back to My Custom Dashboard', ['class' => 'btn-back']);

/* === Φόρμα επιλογής μαθήματος === */
echo '<form method="get" action="view.php" class="report-form">';

$courses = enrol_get_my_courses(['id', 'fullname']);
if (!empty($courses)) {
    echo '<div class="select-wrapper">';
    echo '<select name="id" class="course-select" required>';
    echo '<option value="">Select a course</option>';
    foreach ($courses as $c) {
        echo '<option value="' . $c->id . '">' . format_string($c->fullname) . '</option>';
    }
    echo '</select>';
    echo '</div>';
    echo '<button type="submit" class="btn-primary">View report</button>';
} else {
    echo '<p class="muted">No available courses found.</p>';
}

echo '</form>';

echo '<div class="footer-note">Custom Reports - Moodle Plugin</div>';
echo '</div>';

echo $OUTPUT->footer();
