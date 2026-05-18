<?php
/**
 * Halaman admin untuk mengelola Resources dan Generate soal dengan Gemini AI.
 *
 * Fitur halaman ini:
 *   - Upload / tambah materi teks sebagai resource
 *   - Generate soal dari resource menggunakan Gemini AI
 *   - Lihat daftar resource yang sudah ada
 *   - Hapus resource
 *
 * URL: /local/dailystreak/admin_resources.php?courseid=XX
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/local/dailystreak/classes/gemini_service.php');

// ── Parameter dari URL ──────────────────────────────────────────────────────
$courseid = required_param('courseid', PARAM_INT);
$action   = optional_param('action', '', PARAM_ALPHA);
$resourceid = optional_param('resourceid', 0, PARAM_INT);

// ── Setup Moodle page ───────────────────────────────────────────────────────
$course  = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($courseid);

require_login($course);
require_capability('moodle/course:manageactivities', $context);  // Hanya admin/teacher

$PAGE->set_url('/local/dailystreak/admin_resources.php', ['courseid' => $courseid]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('manage_resources', 'local_dailystreak'));
$PAGE->set_heading($course->fullname . ' – ' . get_string('manage_resources', 'local_dailystreak'));

// ── Handle Actions ──────────────────────────────────────────────────────────

// Aksi: Generate soal dari resource menggunakan Gemini AI
if ($action === 'generate' && $resourceid) {
    require_sesskey();
    try {
        $resource   = $DB->get_record('local_dailystreak_resources', ['id' => $resourceid], '*', MUST_EXIST);
        $count      = optional_param('count', get_config('local_dailystreak', 'questions_per_day'), PARAM_INT);
        $tasktype   = optional_param('tasktype', 'mcq', PARAM_ALPHA);

        // Generate soal via Gemini
        $gemini = new \local_dailystreak\gemini_service();
        $tasks  = $gemini->generate_tasks_from_resource($resource, $count, $tasktype);

        // Tentukan tanggal soal (besok agar siap dipakai)
        $taskdate = \local_dailystreak\streak_manager::get_day_start(time() + DAYSECS);

        // Simpan semua soal ke database
        $saved_count = 0;
        foreach ($tasks as $task) {
            $record             = new stdClass();
            $record->resourceid = $resourceid;
            $record->courseid   = $courseid;
            $record->taskdate   = $taskdate;
            $record->question   = $task->question;
            $record->options    = $task->options;
            $record->answer     = $task->answer;
            $record->explanation = $task->explanation;
            $record->tasktype   = $task->tasktype;
            $record->timecreated = time();

            $DB->insert_record('local_dailystreak_tasks', $record);
            $saved_count++;
        }

        redirect(
            new moodle_url('/local/dailystreak/admin_resources.php', ['courseid' => $courseid]),
            get_string('tasks_generated_success', 'local_dailystreak', $saved_count),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );

    } catch (\moodle_exception $e) {
        redirect(
            new moodle_url('/local/dailystreak/admin_resources.php', ['courseid' => $courseid]),
            get_string('tasks_generated_error', 'local_dailystreak') . ': ' . $e->getMessage(),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }
}

// Aksi: Tambah resource baru
if ($action === 'addresource' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();

    $title   = required_param('title', PARAM_TEXT);
    $content = required_param('content', PARAM_RAW);

    if (!empty($title) && !empty($content)) {
        $resource               = new stdClass();
        $resource->courseid     = $courseid;
        $resource->title        = $title;
        $resource->content      = $content;
        $resource->createdby    = $USER->id;
        $resource->timecreated  = time();
        $resource->timemodified = time();
        $resource->active       = 1;
        $DB->insert_record('local_dailystreak_resources', $resource);

        redirect(
            new moodle_url('/local/dailystreak/admin_resources.php', ['courseid' => $courseid]),
            get_string('resource_saved', 'local_dailystreak'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

// Aksi: Hapus resource
if ($action === 'delete' && $resourceid) {
    require_sesskey();
    $DB->delete_records('local_dailystreak_resources', ['id' => $resourceid]);
    $DB->delete_records('local_dailystreak_tasks', ['resourceid' => $resourceid]);
    redirect(
        new moodle_url('/local/dailystreak/admin_resources.php', ['courseid' => $courseid]),
        get_string('resource_deleted', 'local_dailystreak'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// ── Ambil semua resource untuk ditampilkan ──────────────────────────────────
$resources = $DB->get_records('local_dailystreak_resources',
    ['courseid' => $courseid],
    'timecreated DESC'
);

// ── Output HTML ─────────────────────────────────────────────────────────────
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manage_resources', 'local_dailystreak'));

// Form Tambah Resource Baru
echo html_writer::start_tag('div', ['class' => 'card mb-4 p-3']);
echo html_writer::tag('h4', get_string('add_resource', 'local_dailystreak'));
echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => new moodle_url('/local/dailystreak/admin_resources.php', [
        'courseid' => $courseid,
        'action'   => 'addresource',
    ])
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

echo html_writer::tag('div',
    html_writer::tag('label', get_string('resource_title', 'local_dailystreak'), ['for' => 'rtitle']) .
    html_writer::empty_tag('input', ['type' => 'text', 'id' => 'rtitle', 'name' => 'title',
        'class' => 'form-control mb-2', 'required' => 'required', 'placeholder' => 'Contoh: Materi Bab 1 – Pengenalan OOP'])
, ['class' => 'form-group']);

echo html_writer::tag('div',
    html_writer::tag('label', get_string('resource_content', 'local_dailystreak'), ['for' => 'rcontent']) .
    html_writer::tag('textarea', '', ['id' => 'rcontent', 'name' => 'content',
        'class' => 'form-control mb-2', 'rows' => 8, 'required' => 'required',
        'placeholder' => 'Paste isi materi di sini. Semakin detail materi, semakin baik kualitas soal yang dihasilkan Gemini.'])
, ['class' => 'form-group']);

echo html_writer::tag('button', get_string('save_resource', 'local_dailystreak'),
    ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');
echo html_writer::end_tag('div');

// Daftar Resource yang sudah ada
echo html_writer::tag('h4', get_string('existing_resources', 'local_dailystreak'));

if (empty($resources)) {
    echo $OUTPUT->notification(get_string('no_resources', 'local_dailystreak'), 'info');
} else {
    echo html_writer::start_tag('div', ['class' => 'table-responsive']);
    echo html_writer::start_tag('table', ['class' => 'table table-bordered table-hover']);
    echo html_writer::tag('thead', html_writer::tag('tr',
        html_writer::tag('th', '#') .
        html_writer::tag('th', 'Judul Materi') .
        html_writer::tag('th', 'Tanggal Upload') .
        html_writer::tag('th', 'Aksi')
    ));
    echo html_writer::start_tag('tbody');

    foreach ($resources as $r) {
        $generate_url = new moodle_url('/local/dailystreak/admin_resources.php', [
            'courseid'   => $courseid,
            'action'     => 'generate',
            'resourceid' => $r->id,
            'sesskey'    => sesskey(),
        ]);
        $delete_url = new moodle_url('/local/dailystreak/admin_resources.php', [
            'courseid'   => $courseid,
            'action'     => 'delete',
            'resourceid' => $r->id,
            'sesskey'    => sesskey(),
        ]);

        echo html_writer::tag('tr',
            html_writer::tag('td', $r->id) .
            html_writer::tag('td', format_string($r->title)) .
            html_writer::tag('td', userdate($r->timecreated)) .
            html_writer::tag('td',
                html_writer::link($generate_url,
                    get_string('generate_tasks', 'local_dailystreak'),
                    ['class' => 'btn btn-sm btn-success mr-1',
                     'onclick' => 'return confirm("' . get_string('confirm_generate', 'local_dailystreak') . '")']
                ) .
                html_writer::link($delete_url,
                    get_string('delete', 'local_dailystreak'),
                    ['class' => 'btn btn-sm btn-danger',
                     'onclick' => 'return confirm("' . get_string('confirm_delete', 'local_dailystreak') . '")']
                )
            )
        );
    }

    echo html_writer::end_tag('tbody');
    echo html_writer::end_tag('table');
    echo html_writer::end_tag('div');
}

echo $OUTPUT->footer();
