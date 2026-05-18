<?php
/**
 * Halaman Leaderboard – menampilkan ranking streak tertinggi di course.
 *
 * URL: /local/dailystreak/leaderboard.php?courseid=XX
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/local/dailystreak/classes/streak_manager.php');

$courseid = required_param('courseid', PARAM_INT);

$course  = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($courseid);

require_login($course);

$PAGE->set_url('/local/dailystreak/leaderboard.php', ['courseid' => $courseid]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('leaderboard', 'local_dailystreak'));
$PAGE->set_heading($course->fullname . ' – Leaderboard');

$leaders = \local_dailystreak\streak_manager::get_leaderboard($courseid, 20);

echo $OUTPUT->header();
echo html_writer::tag('h3', '🏆 ' . get_string('leaderboard', 'local_dailystreak'));

if (empty($leaders)) {
    echo $OUTPUT->notification(get_string('no_streaks_yet', 'local_dailystreak'), 'info');
} else {
    echo html_writer::start_tag('table', ['class' => 'table table-bordered table-hover']);
    echo html_writer::tag('thead', html_writer::tag('tr',
        html_writer::tag('th', '#') .
        html_writer::tag('th', 'Nama') .
        html_writer::tag('th', '🔥 Streak Saat Ini') .
        html_writer::tag('th', '⭐ Streak Terpanjang') .
        html_writer::tag('th', '📝 Total Soal')
    ));
    echo html_writer::start_tag('tbody');

    $rank = 1;
    foreach ($leaders as $l) {
        $is_me = ($l->userid == $USER->id);
        $row_class = $is_me ? 'table-warning' : '';
        $medal = '';
        if ($rank === 1) $medal = '🥇 ';
        elseif ($rank === 2) $medal = '🥈 ';
        elseif ($rank === 3) $medal = '🥉 ';

        echo html_writer::tag('tr',
            html_writer::tag('td', $medal . $rank) .
            html_writer::tag('td', fullname($l) . ($is_me ? ' <span class="badge badge-primary">Kamu</span>' : '')) .
            html_writer::tag('td', html_writer::tag('strong', $l->current_streak . ' hari')) .
            html_writer::tag('td', $l->longest_streak . ' hari') .
            html_writer::tag('td', $l->total_tasks_done . ' soal'),
            ['class' => $row_class]
        );
        $rank++;
    }

    echo html_writer::end_tag('tbody');
    echo html_writer::end_tag('table');
}

echo html_writer::link(
    new moodle_url('/local/dailystreak/daily_activity.php', ['courseid' => $courseid]),
    '← Kembali ke Daily Activity',
    ['class' => 'btn btn-outline-secondary']
);

echo $OUTPUT->footer();
