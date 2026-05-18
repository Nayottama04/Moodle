<?php
/**
 * Halaman Daily Activities untuk Mahasiswa/User.
 *
 * Fitur:
 *   - Tampilkan soal hari ini
 *   - Submit jawaban
 *   - Tampilkan streak saat ini
 *   - Feedback benar/salah setelah submit
 *
 * URL: /local/dailystreak/daily_activity.php?courseid=XX
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/local/dailystreak/classes/streak_manager.php');

// ── Parameter & Setup ───────────────────────────────────────────────────────
$courseid = required_param('courseid', PARAM_INT);
$action   = optional_param('action', '', PARAM_ALPHA);

$course  = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($courseid);

require_login($course);
require_capability('mod/assign:submit', $context);  // Hanya user yang terdaftar di course

$PAGE->set_url('/local/dailystreak/daily_activity.php', ['courseid' => $courseid]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('daily_activity', 'local_dailystreak'));
$PAGE->set_heading($course->fullname);

// ── Handle Submit Jawaban ───────────────────────────────────────────────────
$feedback_messages = [];

if ($action === 'submit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();

    $submitted_answers = optional_param_array('answers', [], PARAM_TEXT);

    foreach ($submitted_answers as $taskid => $useranswer) {
        $taskid = (int)$taskid;
        if (empty($useranswer)) continue;

        try {
            $attempt = \local_dailystreak\streak_manager::submit_answer(
                $USER->id, $taskid, $courseid, $useranswer
            );

            // Ambil soal untuk tampilkan feedback
            $task = $DB->get_record('local_dailystreak_tasks', ['id' => $taskid]);
            $feedback_messages[$taskid] = [
                'correct'     => (bool)$attempt->iscorrect,
                'answer'      => $task->answer,
                'explanation' => $task->explanation,
                'question'    => $task->question,
            ];
        } catch (\moodle_exception $e) {
            // Soal sudah pernah dikerjakan, skip
        }
    }
}

// ── Ambil Data untuk Tampilan ───────────────────────────────────────────────
$streak  = \local_dailystreak\streak_manager::get_or_create_streak($USER->id, $courseid);
$tasks   = \local_dailystreak\streak_manager::get_todays_tasks($courseid);
$done_today = \local_dailystreak\streak_manager::has_user_completed_today($USER->id, $courseid);

// Ambil daftar taskid yang sudah dijawab user hari ini
$today_start = \local_dailystreak\streak_manager::get_day_start(time());
$today_end   = $today_start + DAYSECS;
$my_attempts = [];
if ($tasks) {
    $task_ids = array_keys($tasks);
    list($in_sql, $in_params) = $DB->get_in_or_equal($task_ids);
    $in_params[] = $USER->id;
    $rows = $DB->get_records_sql(
        "SELECT taskid, useranswer, iscorrect
         FROM {local_dailystreak_attempts}
         WHERE taskid {$in_sql} AND userid = ?",
        $in_params
    );
    foreach ($rows as $row) {
        $my_attempts[$row->taskid] = $row;
    }
}

// ── Output HTML ─────────────────────────────────────────────────────────────
echo $OUTPUT->header();

// ── Streak Banner ───────────────────────────────────────────────────────────
$streak_color = $streak->current_streak >= 7 ? 'bg-warning text-dark' : 'bg-primary text-white';
echo html_writer::start_tag('div', ['class' => "alert {$streak_color} d-flex align-items-center mb-4"]);
echo html_writer::tag('span', '🔥', ['style' => 'font-size:2rem;margin-right:12px;']);
echo html_writer::start_tag('div');
echo html_writer::tag('h5',
    get_string('current_streak', 'local_dailystreak') . ': ' .
    html_writer::tag('strong', $streak->current_streak . ' ' . get_string('days', 'local_dailystreak')),
    ['class' => 'mb-0']
);
echo html_writer::tag('small',
    get_string('longest_streak', 'local_dailystreak') . ': ' . $streak->longest_streak . ' ' .
    get_string('days', 'local_dailystreak') . ' &nbsp;|&nbsp; ' .
    get_string('total_done', 'local_dailystreak') . ': ' . $streak->total_tasks_done . ' soal'
);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

// ── Status Hari Ini ─────────────────────────────────────────────────────────
if ($done_today && empty($feedback_messages)) {
    echo $OUTPUT->notification(
        '✅ ' . get_string('already_done_today', 'local_dailystreak'),
        'notifysuccess'
    );
}

// ── Soal Hari Ini ───────────────────────────────────────────────────────────
echo html_writer::tag('h3', '📝 ' . get_string('todays_tasks', 'local_dailystreak'));

if (empty($tasks)) {
    echo $OUTPUT->notification(get_string('no_tasks_today', 'local_dailystreak'), 'info');
} else {
    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => new moodle_url('/local/dailystreak/daily_activity.php', [
            'courseid' => $courseid,
            'action'   => 'submit',
        ])
    ]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

    $no = 1;
    foreach ($tasks as $task) {
        $already_answered = isset($my_attempts[$task->id]);
        $my_answer        = $already_answered ? $my_attempts[$task->id]->useranswer : null;
        $is_correct       = $already_answered ? (bool)$my_attempts[$task->id]->iscorrect : null;

        $card_class = 'card mb-3';
        if ($already_answered) {
            $card_class .= $is_correct ? ' border-success' : ' border-danger';
        }

        echo html_writer::start_tag('div', ['class' => $card_class]);
        echo html_writer::start_tag('div', ['class' => 'card-body']);

        // Nomor dan pertanyaan
        echo html_writer::tag('h6',
            "Soal {$no}. " . format_text($task->question, FORMAT_HTML),
            ['class' => 'card-title']
        );

        // Tampilkan feedback jika sudah submit
        if (isset($feedback_messages[$task->id])) {
            $fb = $feedback_messages[$task->id];
            $fb_class = $fb['correct'] ? 'alert-success' : 'alert-danger';
            $fb_icon  = $fb['correct'] ? '✅ Benar!' : '❌ Salah!';
            echo html_writer::tag('div',
                html_writer::tag('strong', $fb_icon) . '<br>' .
                'Jawaban benar: <strong>' . $fb['answer'] . '</strong><br>' .
                format_text($fb['explanation'], FORMAT_HTML),
                ['class' => "alert {$fb_class} py-2"]
            );
        }

        // Soal Pilihan Ganda
        if ($task->tasktype === 'mcq' && !empty($task->options)) {
            $options = json_decode($task->options, true);

            foreach ($options as $key => $value) {
                $is_my_answer    = ($my_answer === $key);
                $is_right_answer = (isset($feedback_messages[$task->id]) && $key === $feedback_messages[$task->id]['answer']);

                $label_class = 'd-block p-2 rounded mb-1 ';
                if ($already_answered && $is_my_answer) {
                    $label_class .= $is_correct ? 'bg-success text-white' : 'bg-danger text-white';
                } elseif ($is_right_answer) {
                    $label_class .= 'bg-success text-white';
                } else {
                    $label_class .= 'bg-light';
                }

                $input_attrs = [
                    'type'  => 'radio',
                    'name'  => "answers[{$task->id}]",
                    'value' => $key,
                    'class' => 'mr-2',
                ];
                if ($already_answered) {
                    $input_attrs['disabled'] = 'disabled';
                }
                if ($is_my_answer || ($done_today && $already_answered && $is_my_answer)) {
                    $input_attrs['checked'] = 'checked';
                }

                echo html_writer::tag('label',
                    html_writer::empty_tag('input', $input_attrs) .
                    "<strong>{$key}.</strong> " . format_string($value),
                    ['class' => $label_class]
                );
            }
        }

        echo html_writer::end_tag('div');  // card-body
        echo html_writer::end_tag('div');  // card
        $no++;
    }

    // Tombol Submit (hanya tampil jika belum done hari ini)
    if (!$done_today || !empty($feedback_messages)) {
        $has_unanswered = false;
        foreach ($tasks as $task) {
            if (!isset($my_attempts[$task->id])) {
                $has_unanswered = true;
                break;
            }
        }
        if ($has_unanswered) {
            echo html_writer::tag('button',
                '✅ ' . get_string('submit_answers', 'local_dailystreak'),
                ['type' => 'submit', 'class' => 'btn btn-success btn-lg']
            );
        }
    }

    echo html_writer::end_tag('form');
}

// ── Link ke Leaderboard ─────────────────────────────────────────────────────
echo html_writer::tag('div',
    html_writer::link(
        new moodle_url('/local/dailystreak/leaderboard.php', ['courseid' => $courseid]),
        '🏆 ' . get_string('view_leaderboard', 'local_dailystreak'),
        ['class' => 'btn btn-outline-primary mt-3']
    ),
    ['class' => 'mt-3']
);

echo $OUTPUT->footer();
