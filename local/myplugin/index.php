<?php
require_once(__DIR__ . '/../../config.php');
require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/myplugin/index.php'));
$PAGE->set_title('Custom Moodle Dashboard');
$PAGE->set_heading(''); // Δεν θα ξαναφαίνεται δεύτερος τίτλος
$PAGE->set_pagelayout('standard');

$PAGE->requires->css('/local/myplugin/style.css');

// Παίρνουμε ενεργό tab
$tab = optional_param('tab', 'courses', PARAM_ALPHA);

echo $OUTPUT->header();

echo '<div class="plugin-wrapper">';
echo '<h2 class="plugin-title">📊 Custom Moodle Dashboard</h2>';
echo '<p class="plugin-subtitle">Welcome, ' . fullname($USER) . '! Explore courses, users and reports.</p>';

// ----- Tabs -----
$tabs = [
    'courses' => '📚 Courses',
    'users'   => '👥 Users',
    'reports' => '📈 Reports'
];
echo '<div class="tabs">';
foreach ($tabs as $key => $label) {
    $active = ($tab === $key) ? 'active' : '';
    echo '<a class="tablink ' . $active . '" href="?tab=' . $key . '">' . $label . '</a>';
}
echo '</div>';
echo '<div class="tabcontent">';

// === COURSES TAB ===
if ($tab === 'courses') {
    echo '<h3>📚 Available Courses</h3>';
    $courses = $DB->get_records('course', null, 'fullname ASC');

    if ($courses) {
        echo '<div class="grid-container">';
        foreach ($courses as $course) {
            if ($course->id == 1) continue;
            $cctx = context_course::instance($course->id);
            $enrolled = count_enrolled_users($cctx);

            echo '<div class="card">';
            echo '<h4>' . format_string($course->fullname) . '</h4>';
            echo '<p><b>Shortname:</b> ' . s($course->shortname) . '</p>';
            echo '<p><b>Created:</b> ' . userdate($course->timecreated) . '</p>';
            echo '<p><b>Enrolled users:</b> ' . $enrolled . '</p>';
            echo '<a class="btn" href="' . new moodle_url('/local/myplugin/course.php', ['id' => $course->id]) . '">View details</a>';
            // Κουμπί για αναλυτικά reports του μαθήματος
            echo '<a class="btn" style="background:#28a745;margin-left:8px;" href="' 
                 . $CFG->wwwroot . '/local/customreports/view.php?id=' . $course->id 
                 . '">📊 Reports</a>';
            echo '</div>';
        }
        echo '</div>';
    } else {
        echo '<p class="empty">No courses found.</p>';
    }
}

// === USERS TAB ===
if ($tab === 'users') {
    echo '<h3>👥 Registered Users</h3>';
    $users = $DB->get_records_select('user', 'id > 1 AND deleted = 0', null, 'firstname ASC', 'id, firstname, lastname, email, lastaccess');

    if ($users) {
        echo '<table class="usertable">';
        echo '<tr><th>Name</th><th>Email</th><th>Last access</th></tr>';
        foreach ($users as $u) {
            $last = $u->lastaccess ? userdate($u->lastaccess) : 'Never';
            echo '<tr>';
            echo '<td>' . fullname($u) . '</td>';
            echo '<td>' . s($u->email) . '</td>';
            echo '<td>' . $last . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p class="empty">No users found.</p>';
    }
}

// === REPORTS TAB ===
if ($tab === 'reports') {
    echo '<h3>📈 Reports & Analytics</h3>';

    $totalcourses = max(0, $DB->count_records('course') - 1);
    $totalusers   = max(0, $DB->count_records('user') - 1);
    $totalenrols  = $DB->count_records('user_enrolments');
    $todaystart   = strtotime("today");
    $activeusers  = $DB->count_records_select('user', "lastaccess >= ?", [$todaystart]);

    // Summary Cards (real data)
    echo '<div class="report-grid">';
    echo '<div class="report-card"><h4>📚 Total Courses</h4><p class="big-number">' . $totalcourses . '</p></div>';
    echo '<div class="report-card"><h4>👥 Total Users</h4><p class="big-number">' . $totalusers . '</p></div>';
    echo '<div class="report-card"><h4>🧾 Total Enrollments</h4><p class="big-number">' . $totalenrols . '</p></div>';
    echo '<div class="report-card"><h4>🔥 Active Today</h4><p class="big-number">' . $activeusers . '</p></div>';
    echo '</div>';

    // === Chart: Users per Course (real data)
    echo '<div class="chart-section">';
    echo '<h4>📊 Users per Course</h4>';

    $chart = new core\chart_bar();
    $chart->set_title('Users per Course');

    $labels = [];
    $data   = [];

    $courses = $DB->get_records('course', null, 'fullname ASC');
    foreach ($courses as $c) {
        if ($c->id == 1) continue;
        $labels[] = format_string($c->shortname ?: $c->fullname);
        $cctx = context_course::instance($c->id);
        $data[] = count_enrolled_users($cctx);
    }

    $series = new core\chart_series('Enrolled Users', $data);
    $chart->add_series($series);
    $chart->set_labels($labels);
    echo $OUTPUT->render($chart);
    echo '</div>';

    // ⚠️ Removed: Dummy "Average Grades (Sample)" chart
}

echo '</div>'; // tabcontent
echo '<hr><p class="footer-note">Custom Dashboard Plugin - Moodle Project</p>';
echo '</div>'; // plugin-wrapper

echo $OUTPUT->footer();
