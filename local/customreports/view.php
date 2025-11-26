<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('id', PARAM_INT);

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
require_login($course);
$context = context_course::instance($courseid);
require_capability('local/customreports:view', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/customreports/view.php', ['id' => $courseid]));
$PAGE->set_title('Custom Reports - ' . format_string($course->fullname));
$PAGE->set_pagelayout('standard');
$PAGE->requires->css('/local/customreports/styles.css');

echo $OUTPUT->header();

echo '<div class="plugin-wrapper">';

/* Back to Reports */
echo html_writer::link(new moodle_url('/local/customreports/index.php'), '⬅ Back to Reports', ['class' => 'btn-back']);

/* Title */
echo '<h2 class="plugin-title">📊 ' . format_string($course->fullname) . '</h2>';
echo '<p class="plugin-subtitle">Course analytics, activity, and quiz timelines.</p>';

/* === Summary cards === */
$enrolled   = local_customreports_count_enrolled_users_in_course($courseid);
$totalviews = local_customreports_total_views($courseid);
$active24   = local_customreports_active_users_last24h($courseid);
$least      = local_customreports_least_visited($courseid);
$leasttext  = ($least) ? ucfirst($least->modname) . ' #' . $least->id . ' (' . $least->visits . ')' : '-';

echo '<div class="grid4">';
echo '<div class="card"><h4>Enrolled Users</h4><div class="big">'.$enrolled.'</div></div>';
echo '<div class="card"><h4>Total Views</h4><div class="big">'.$totalviews.'</div></div>';
echo '<div class="card"><h4>Active Users (24h)</h4><div class="big">'.$active24.'</div></div>';
echo '<div class="card"><h4>Least Visited</h4><div>'.$leasttext.'</div></div>';
echo '</div>';

/* === Visits per module (bar) === */
$modstats = local_customreports_visits_per_module($courseid);
if (!empty($modstats['labels'])) {
    $chart1 = new core\chart_bar();
    $chart1->set_title('Visits per Module');
    $chart1->set_labels($modstats['labels']);
    $chart1->add_series(new core\chart_series('Visits', $modstats['data']));
    echo '<div class="section"><div class="chartbox">';
    echo '<h4>Visits per Module</h4>';
    echo $OUTPUT->render($chart1);
    echo '</div></div>';
}

/* === Views last 30 days (line) === */
$daily = local_customreports_views_last_30_days($courseid);
if (!empty($daily['labels'])) {
    $chart2 = new core\chart_line();
    $chart2->set_title('Views last 30 days');
    $chart2->set_labels($daily['labels']);
    $chart2->add_series(new core\chart_series('Views', $daily['data']));
    echo '<div class="section"><div class="chartbox">';
    echo '<h4>Views last 30 days</h4>';
    echo $OUTPUT->render($chart2);
    echo '</div></div>';
}

/* === PIE 1: Visits by activity type === */
$bytype = local_customreports_visits_by_modtype($courseid);
if (!empty($bytype['labels']) && array_sum($bytype['data']) > 0) {
    $pie1 = new core\chart_pie();
    $pie1->set_title('Visits by activity type');
    $pie1->add_series(new core\chart_series('', $bytype['data']));
    $pie1->set_labels($bytype['labels']);
    echo '<div class="section"><div class="chartbox">';
    echo '<h4>Visits by activity type</h4>';
    echo $OUTPUT->render($pie1);
    echo '</div></div>';
} else {
    echo '<div class="section"><p class="muted">No activity views logged yet.</p></div>';
}

/* === PIE 2: Quiz attempts status === */
$qstatus = local_customreports_quiz_attempt_status($courseid);
if (array_sum($qstatus['data']) > 0) {
    $pie2 = new core\chart_pie();
    $pie2->set_title('Quiz attempts status');
    $pie2->add_series(new core\chart_series('', $qstatus['data']));
    $pie2->set_labels($qstatus['labels']);
    echo '<div class="section"><div class="chartbox">';
    echo '<h4>Quiz attempts status</h4>';
    echo $OUTPUT->render($pie2);
    echo '</div></div>';
} else {
    echo '<div class="section"><p class="muted">No quiz attempts found.</p></div>';
}

/* === Quiz time metrics (avg/min/max per quiz) === */
$quizstats = local_customreports_quiz_time_stats($courseid);
echo '<div class="section">';
echo '<h3>⏱ Quiz Time Metrics</h3>';
if (!empty($quizstats['records'])) {
    $chartquiz = new core\chart_bar();
    $chartquiz->set_title('Average Time per Quiz (minutes)');
    $chartquiz->set_labels($quizstats['labels']);
    $chartquiz->add_series(new core\chart_series('Avg Minutes', $quizstats['avg_minutes']));
    echo '<div class="chartbox">';
    echo '<h4>Average Time per Quiz (minutes)</h4>';
    echo $OUTPUT->render($chartquiz);
    echo '</div>';

    echo '<table class="table"><tr><th>Quiz</th><th>Attempts</th><th>Avg</th><th>Min</th><th>Max</th></tr>';
    foreach ($quizstats['records'] as $r) {
        echo '<tr>';
        echo '<td>' . format_string($r->name) . '</td>';
        echo '<td>' . (int)$r->attempts . '</td>';
        echo '<td>' . local_customreports_format_duration((int)$r->avgdur) . '</td>';
        echo '<td>' . local_customreports_format_duration((int)$r->mindur) . '</td>';
        echo '<td>' . local_customreports_format_duration((int)$r->maxdur) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
} else {
    echo '<p class="muted">No finished quiz attempts yet.</p>';
}
echo '</div>';

/* === Quiz Attempt Timeline === */
$timeline = local_customreports_quiz_attempts_timeline($courseid, 50);
echo '<div class="section">';
echo '<h3>🗓 Quiz Attempt Timeline</h3>';
if (!empty($timeline)) {
    echo '<table class="table">';
    echo '<tr><th>User</th><th>Quiz</th><th>Started</th><th>Finished</th><th>Duration</th><th>Status</th></tr>';
    foreach ($timeline as $t) {
        $name = fullname((object)['firstname'=>$t->firstname, 'lastname'=>$t->lastname]);
        $started  = $t->timestart  ? userdate($t->timestart)  : '-';
        $finished = $t->timefinish ? userdate($t->timefinish) : ($t->state === 'inprogress' ? 'In progress' : '-');

        $duration = '-';
        if ((int)$t->timestart > 0) {
            if ((int)$t->timefinish > 0) {
                $duration = local_customreports_format_duration((int)$t->timefinish - (int)$t->timestart);
            } elseif ($t->state === 'inprogress') {
                $duration = local_customreports_format_duration(time() - (int)$t->timestart);
            }
        }

        $statusclass = 'status-badge status-' . strtolower($t->state); // finished/inprogress/abandoned/overdue

        echo '<tr>';
        echo '<td>' . s($name) . '<br><span class="muted">'.s($t->email).'</span></td>';
        echo '<td>' . format_string($t->quizname) . '</td>';
        echo '<td class="nowrap">' . $started . '</td>';
        echo '<td class="nowrap">' . $finished . '</td>';
        echo '<td class="nowrap">' . $duration . '</td>';
        echo '<td><span class="'.$statusclass.'">'.ucfirst($t->state).'</span></td>';
        echo '</tr>';
    }
    echo '</table>';
} else {
    echo '<p class="muted">No quiz attempts recorded yet.</p>';
}
echo '</div>';

/* === Top Users by Total Quiz Time === */
$quiztop = local_customreports_quiz_time_top_users($courseid);
echo '<div class="section">';
echo '<h3>🏆 Top Users by Total Quiz Time</h3>';
if (!empty($quiztop)) {
    echo '<table class="table"><tr><th>User</th><th>Email</th><th>Total Time</th></tr>';
    foreach ($quiztop as $u) {
        $name = fullname((object)['firstname'=>$u->firstname,'lastname'=>$u->lastname]);
        echo '<tr>';
        echo '<td>' . s($name) . '</td>';
        echo '<td>' . s($u->email) . '</td>';
        echo '<td>' . local_customreports_format_duration((int)$u->seconds) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
} else {
    echo '<p class="muted">No quiz activity yet.</p>';
}
echo '</div>';

echo '<div class="footer-note">Custom Reports - Moodle Plugin</div>';
echo '</div>';

echo $OUTPUT->footer();
