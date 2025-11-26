<?php
/**
 * Custom Reports - Library functions
 */

defined('MOODLE_INTERNAL') || die();

/** Πλήθος εγγεγραμμένων χρηστών στο μάθημα */
function local_customreports_count_enrolled_users_in_course(int $courseid): int {
    $context = context_course::instance($courseid);
    $users = get_enrolled_users($context, '', 0, 'u.id');
    return count($users);
}

/** Σύνολο views (από logstore) */
function local_customreports_total_views(int $courseid): int {
    global $DB;
    $sql = "SELECT COUNT(id) FROM {logstore_standard_log} WHERE courseid = :cid";
    return (int)$DB->count_records_sql($sql, ['cid' => $courseid]);
}

/** Ενεργοί χρήστες τελευταίων 24 ωρών */
function local_customreports_active_users_last24h(int $courseid): int {
    global $DB;
    $since = time() - 24 * 3600;
    $sql = "SELECT COUNT(DISTINCT userid)
              FROM {logstore_standard_log}
             WHERE courseid = :cid AND timecreated > :since";
    return (int)$DB->count_records_sql($sql, ['cid' => $courseid, 'since' => $since]);
}

/** Λιγότερο επισκέψιμο module βάσει logs */
function local_customreports_least_visited(int $courseid) {
    global $DB;
    $sql = "SELECT contextinstanceid AS id, target AS modname, COUNT(id) AS visits
              FROM {logstore_standard_log}
             WHERE courseid = :cid AND target IS NOT NULL
          GROUP BY contextinstanceid, target
          ORDER BY visits ASC";
    return $DB->get_record_sql($sql, ['cid' => $courseid]);
}

/** Επισκέψεις ανά module (για bar chart) */
function local_customreports_visits_per_module(int $courseid): array {
    global $DB;
    $sql = "SELECT target, COUNT(id) AS views
              FROM {logstore_standard_log}
             WHERE courseid = :cid AND target IS NOT NULL
          GROUP BY target
          ORDER BY views DESC";
    $records = $DB->get_records_sql($sql, ['cid' => $courseid]);
    $labels = []; $data = [];
    foreach ($records as $r) {
        $labels[] = ucfirst($r->target);
        $data[]   = (int)$r->views;
    }
    return ['labels' => $labels, 'data' => $data];
}

/** Views ανά ημέρα (τελευταίες 30 ημέρες) για line chart */
function local_customreports_views_last_30_days(int $courseid): array {
    global $DB;
    $since = time() - 30 * 24 * 3600;
    $sql = "SELECT DATE(FROM_UNIXTIME(timecreated)) AS day, COUNT(id) AS views
              FROM {logstore_standard_log}
             WHERE courseid = :cid AND timecreated > :since
          GROUP BY day
          ORDER BY day ASC";
    $records = $DB->get_records_sql($sql, ['cid' => $courseid, 'since' => $since]);
    $labels = []; $data = [];
    foreach ($records as $r) {
        $labels[] = $r->day;
        $data[]   = (int)$r->views;
    }
    return ['labels' => $labels, 'data' => $data];
}

/** Top ενεργοί χρήστες βάσει actions στα logs */
function local_customreports_top_active_users(int $courseid, int $limit = 10): array {
    global $DB;
    $sql = "SELECT u.id, u.firstname, u.lastname, u.email, COUNT(l.id) AS actions
              FROM {user} u
              JOIN {logstore_standard_log} l ON l.userid = u.id
             WHERE l.courseid = :cid
          GROUP BY u.id, u.firstname, u.lastname, u.email
          ORDER BY actions DESC";
    return $DB->get_records_sql($sql, ['cid' => $courseid], 0, $limit);
}

/** Format seconds to H:MM:SS */
function local_customreports_format_duration(int $seconds): string {
    if ($seconds <= 0) return '0:00';
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    return ($h ? $h . ':' : '') . sprintf('%02d:%02d', $m, $s);
}

/** Στατιστικά χρόνου κουίζ (avg/min/max ανά quiz) */
function local_customreports_quiz_time_stats(int $courseid): array {
    global $DB;
    $sql = "SELECT q.id, q.name,
                   COUNT(qa.id) AS attempts,
                   AVG(qa.timefinish - qa.timestart) AS avgdur,
                   MIN(qa.timefinish - qa.timestart) AS mindur,
                   MAX(qa.timefinish - qa.timestart) AS maxdur
              FROM {quiz} q
              JOIN {quiz_attempts} qa
                ON qa.quiz = q.id
               AND qa.state = 'finished'
               AND qa.timefinish > 0
             WHERE q.course = :cid
          GROUP BY q.id, q.name
          ORDER BY q.name ASC";
    $recs = $DB->get_records_sql($sql, ['cid' => $courseid]);

    $labels = []; $avgmin = [];
    foreach ($recs as $r) {
        $labels[] = format_string($r->name);
        $avgmin[] = round(((float)$r->avgdur) / 60, 1); // λεπτά
    }
    return ['records' => $recs, 'labels' => $labels, 'avg_minutes' => $avgmin];
}

/** Top users by total quiz time */
function local_customreports_quiz_time_top_users(int $courseid, int $limit = 10): array {
    global $DB;
    $sql = "SELECT u.id, u.firstname, u.lastname, u.email,
                   SUM(qa.timefinish - qa.timestart) AS seconds
              FROM {quiz} q
              JOIN {quiz_attempts} qa
                ON qa.quiz = q.id
               AND qa.state = 'finished'
               AND qa.timefinish > 0
              JOIN {user} u ON u.id = qa.userid
             WHERE q.course = :cid
          GROUP BY u.id, u.firstname, u.lastname, u.email
          ORDER BY seconds DESC";
    return $DB->get_records_sql($sql, ['cid' => $courseid], 0, $limit);
}

/** NEW: Quiz Attempts Timeline (τελευταίες απόπειρες, finished & inprogress) */
function local_customreports_quiz_attempts_timeline(int $courseid, int $limit = 50): array {
    global $DB;
    $sql = "SELECT qa.id,
                   qa.userid,
                   qa.state,
                   qa.timestart,
                   qa.timefinish,
                   q.id AS quizid,
                   q.name AS quizname,
                   u.firstname,
                   u.lastname,
                   u.email
              FROM {quiz} q
              JOIN {quiz_attempts} qa ON qa.quiz = q.id
              JOIN {user} u          ON u.id = qa.userid
             WHERE q.course = :cid
               AND qa.preview = 0
          ORDER BY qa.timestart DESC";
    return $DB->get_records_sql($sql, ['cid' => $courseid], 0, $limit);
}

/** NEW: Visits by activity type (pie) */
function local_customreports_visits_by_modtype(int $courseid): array {
    global $DB;
    $sql = "SELECT m.name AS modname,
                   COALESCE(COUNT(l.id), 0) AS visits
              FROM {course_modules} cm
              JOIN {modules} m ON m.id = cm.module
         LEFT JOIN {logstore_standard_log} l
                ON l.contextinstanceid = cm.id
               AND l.courseid = cm.course
               AND (l.target = 'course_module' OR l.eventname LIKE '%\\course_module_viewed')
               AND (l.action = 'viewed' OR l.crud = 'r')
             WHERE cm.course = :cid
          GROUP BY m.name
          ORDER BY visits DESC";
    $recs = $DB->get_records_sql($sql, ['cid' => $courseid]);
    $labels = []; $data = [];
    foreach ($recs as $r) {
        $labels[] = ucfirst($r->modname);
        $data[]   = (int)$r->visits;
    }
    return ['labels' => $labels, 'data' => $data];
}

/** NEW: Quiz attempts status breakdown (pie) */
function local_customreports_quiz_attempt_status(int $courseid): array {
    global $DB;

    if (!$DB->record_exists('quiz', ['course' => $courseid])) {
        return ['labels' => ['Finished','In progress','Abandoned','Overdue'], 'data' => [0,0,0,0]];
    }

    $sql = "SELECT qa.state, COUNT(1) AS cnt
              FROM {quiz_attempts} qa
              JOIN {quiz} q ON q.id = qa.quiz
             WHERE q.course = :cid
          GROUP BY qa.state";
    $rows = $DB->get_records_sql($sql, ['cid' => $courseid]);

    $map = ['finished'=>0, 'inprogress'=>0, 'abandoned'=>0, 'overdue'=>0];
    foreach ($rows as $r) {
        $state = strtolower($r->state);
        if (array_key_exists($state, $map)) {
            $map[$state] = (int)$r->cnt;
        }
    }

    return [
        'labels' => ['Finished','In progress','Abandoned','Overdue'],
        'data'   => [$map['finished'], $map['inprogress'], $map['abandoned'], $map['overdue']],
    ];
}
