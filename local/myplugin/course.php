<?php
require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$course   = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

require_login($course);
$context = context_course::instance($courseid);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/myplugin/course.php', ['id' => $courseid]));
$PAGE->set_title('Course Analytics - ' . format_string($course->fullname));
$PAGE->set_heading('');
$PAGE->set_pagelayout('standard');

$PAGE->requires->css('/local/myplugin/style.css');

echo $OUTPUT->header();

echo '<div class="plugin-wrapper">';
echo html_writer::link(
    new moodle_url('/local/myplugin/index.php', ['tab' => 'courses']),
    '⬅ Back to Courses',
    ['class' => 'btn']
);

echo '<h2 class="plugin-title">📘 ' . format_string($course->fullname) . '</h2>';
echo '<p class="plugin-subtitle">Course Modules</p>';

/* -------------------------------------------------------
 * Summary cards (όλα ΔΥΝΑΜΙΚΑ)
 * ----------------------------------------------------- */
// Εγγεγραμμένοι
$enrolled = count_enrolled_users($context);

// Πλήθος δραστηριοτήτων/πόρων στο μάθημα
$activitiescount = $DB->count_records('course_modules', ['course' => $courseid]);

// Προβολές τελευταίων 24 ωρών (read events)
$since24h = time() - 24 * DAYSECS;
$sql24 = "SELECT COUNT(1)
            FROM {logstore_standard_log}
           WHERE courseid = :cid
             AND timecreated >= :since
             AND (action = 'viewed' OR crud = 'r')";
$views24 = (int)$DB->count_records_sql($sql24, ['cid' => $courseid, 'since' => $since24h]);

// Διδάσκοντες (teacher + editingteacher)
$roleids = $DB->get_fieldset_sql("SELECT id FROM {role} WHERE shortname IN ('teacher','editingteacher')");
$teachers = 0;
if ($roleids) {
    list($insql, $inparams) = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED);
    $teacherSQL = "SELECT COUNT(DISTINCT ra.userid)
                     FROM {role_assignments} ra
                    WHERE ra.contextid = :ctxid
                      AND ra.roleid $insql";
    $params = array_merge(['ctxid' => $context->id], $inparams);
    $teachers = (int)$DB->count_records_sql($teacherSQL, $params);
}

// Κάρτες
echo '<div class="report-grid">';
echo '<div class="report-card"><h4>👥 Enrolled users</h4><p class="big-number">'.$enrolled.'</p></div>';
echo '<div class="report-card"><h4>🧩 Activities</h4><p class="big-number">'.$activitiescount.'</p></div>';
echo '<div class="report-card"><h4>🔥 Views (24h)</h4><p class="big-number">'.$views24.'</p></div>';
echo '<div class="report-card"><h4>👨‍🏫 Teachers</h4><p class="big-number">'.$teachers.'</p></div>';
echo '</div>';

/* -------------------------------------------------------
 * Σύντομη λίστα modules (πραγματικά)
 * ----------------------------------------------------- */
$cmsql = "SELECT cm.id, cm.instance, m.name AS modname
            FROM {course_modules} cm
            JOIN {modules} m ON m.id = cm.module
           WHERE cm.course = :cid
        ORDER BY cm.id ASC";
$cmrecs = $DB->get_records_sql($cmsql, ['cid' => $courseid]);

echo '<div class="section"><h3>🗂️ Course modules</h3>';
if ($cmrecs) {
    echo '<ul style="text-align:left;margin-top:8px;">';
    foreach ($cmrecs as $cm) {
        echo '<li>• ' . ucfirst($cm->modname) . ' (ID: ' . (int)$cm->id . ')</li>';
    }
    echo '</ul>';
} else {
    echo '<p class="empty">This course does not contain any activities/resources yet.</p>';
}
echo '</div>';

/* -------------------------------------------------------
 * ΝΕΟ Chart (αντί για πίτα): Top participants (interactions)
 * Οριζόντιο bar chart από logstore_standard_log
 * ----------------------------------------------------- */
echo '<div class="section"><div class="chartbox">';
echo '<h4>🏃 Top participants (interactions)</h4>';

$topSQL = "SELECT u.id, u.firstname, u.lastname, COUNT(l.id) AS actions
             FROM {logstore_standard_log} l
             JOIN {user} u ON u.id = l.userid
            WHERE l.courseid = :cid
         GROUP BY u.id, u.firstname, u.lastname
         ORDER BY actions DESC";
$toprecs = $DB->get_records_sql($topSQL, ['cid' => $courseid], 0, 10);

if ($toprecs) {
    $labels = [];
    $data   = [];
    foreach ($toprecs as $r) {
        $labels[] = fullname((object)['firstname'=>$r->firstname,'lastname'=>$r->lastname]);
        $data[]   = (int)$r->actions;
    }
    $bar = new core\chart_bar();
    if (method_exists($bar, 'set_horizontal')) {
        $bar->set_horizontal(true); // κάνει το γράφημα οριζόντιο
    }
    $bar->set_title('Interactions (log entries)');

    $series = new core\chart_series('Actions', $data);
    $bar->add_series($series);
    $bar->set_labels($labels);

    echo $OUTPUT->render($bar);
} else {
    echo '<p class="empty">No interactions recorded yet.</p>';
}
echo '</div></div>';

/* -------------------------------------------------------
 * Πίνακας συμμετεχόντων (πραγματικός)
 * ----------------------------------------------------- */
/* -------------------------------------------------------
 * Πίνακας συμμετεχόντων (ασφαλές fallback, χωρίς errors)
 * ----------------------------------------------------- */
echo '<div class="section"><h3>👥 Participants (sample)</h3>';

$enrolledusers = [];
if (function_exists('enrol_get_enrolled_users')) {
    // Κάποιες εγκαταστάσεις την έχουν διαθέσιμη
    $enrolledusers = enrol_get_enrolled_users(
        $context, '', 0,
        'u.id, u.firstname, u.lastname, u.email, u.lastaccess',
        null, 0, 10
    );
} else {
    // Πάντα διαθέσιμη — ασφαλές fallback
    $enrolledusers = get_enrolled_users(
        $context, '', 0,
        'u.id, u.firstname, u.lastname, u.email, u.lastaccess',
        'u.lastname ASC', 0, 10
    );
}

if (!empty($enrolledusers)) {
    echo '<table class="usertable">';
    echo '<tr><th>Name</th><th>Email</th><th>Last access</th></tr>';
    foreach ($enrolledusers as $u) {
        $last = !empty($u->lastaccess) ? userdate($u->lastaccess) : 'Never';
        echo '<tr>';
        echo '<td>' . fullname($u) . '</td>';
        echo '<td>' . s($u->email) . '</td>';
        echo '<td>' . $last . '</td>';
        echo '</tr>';
    }
    echo '</table>';
} else {
    echo '<p class="empty">No participants found.</p>';
}
echo '</div>';


echo $OUTPUT->footer();
