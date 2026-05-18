<?php
/**
 * Scheduled Task – Auto-generate soal harian setiap hari secara otomatis.
 *
 * Task ini berjalan setiap hari (jadwal di db/tasks.php).
 * Ia akan:
 *   1. Mengambil semua resource aktif
 *   2. Memanggil Gemini untuk membuat soal untuk hari besok
 *   3. Menyimpan soal ke tabel local_dailystreak_tasks
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dailystreak\task;

defined('MOODLE_INTERNAL') || die();

class generate_daily_tasks extends \core\task\scheduled_task {

    /**
     * Nama task yang ditampilkan di antarmuka admin Moodle.
     */
    public function get_name(): string {
        return get_string('pluginname', 'local_dailystreak') . ' – Auto Generate Daily Tasks';
    }

    /**
     * Logika utama task. Dipanggil oleh cron Moodle.
     */
    public function execute(): void {
        global $DB;

        mtrace('[DailyStreak] Memulai generate soal harian...');

        $gemini      = new \local_dailystreak\gemini_service();
        $count       = (int)(get_config('local_dailystreak', 'questions_per_day') ?: 5);
        $tomorrow    = \local_dailystreak\streak_manager::get_day_start(time() + DAYSECS);

        // Ambil semua resource aktif
        $resources = $DB->get_records('local_dailystreak_resources', ['active' => 1]);

        if (empty($resources)) {
            mtrace('[DailyStreak] Tidak ada resource aktif ditemukan.');
            return;
        }

        foreach ($resources as $resource) {
            // Cek apakah soal untuk besok sudah ada
            $existing = $DB->count_records('local_dailystreak_tasks', [
                'resourceid' => $resource->id,
                'taskdate'   => $tomorrow,
            ]);

            if ($existing >= $count) {
                mtrace("[DailyStreak] Resource ID {$resource->id} sudah punya soal untuk besok. Skip.");
                continue;
            }

            try {
                $tasks = $gemini->generate_tasks_from_resource($resource, $count, 'mcq');
                $saved = 0;

                foreach ($tasks as $task) {
                    $record              = new \stdClass();
                    $record->resourceid  = $resource->id;
                    $record->courseid    = $resource->courseid;
                    $record->taskdate    = $tomorrow;
                    $record->question    = $task->question;
                    $record->options     = $task->options;
                    $record->answer      = $task->answer;
                    $record->explanation = $task->explanation;
                    $record->tasktype    = $task->tasktype;
                    $record->timecreated = time();
                    $DB->insert_record('local_dailystreak_tasks', $record);
                    $saved++;
                }

                mtrace("[DailyStreak] Resource '{$resource->title}' → {$saved} soal disimpan untuk besok.");

            } catch (\moodle_exception $e) {
                mtrace("[DailyStreak] ERROR untuk Resource ID {$resource->id}: " . $e->getMessage());
            }
        }

        mtrace('[DailyStreak] Selesai.');
    }
}
