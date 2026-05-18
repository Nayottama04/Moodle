<?php
/**
 * Manager class untuk logika Daily Streak.
 *
 * Class ini menangani:
 *   - Pengecekan apakah user sudah aktif hari ini
 *   - Update streak setelah user submit jawaban
 *   - Kalkulasi streak (bertambah / reset)
 *   - Ambil data streak user
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dailystreak;

defined('MOODLE_INTERNAL') || die();

class streak_manager {

    /**
     * Mengambil atau membuat record streak untuk user di course tertentu.
     *
     * @param int $userid
     * @param int $courseid
     * @return object  Record dari tabel local_dailystreak_streak
     */
    public static function get_or_create_streak(int $userid, int $courseid): object {
        global $DB;

        $streak = $DB->get_record('local_dailystreak_streak', [
            'userid'   => $userid,
            'courseid' => $courseid,
        ]);

        if (!$streak) {
            $streak = new \stdClass();
            $streak->userid           = $userid;
            $streak->courseid         = $courseid;
            $streak->current_streak   = 0;
            $streak->longest_streak   = 0;
            $streak->last_active_day  = null;
            $streak->total_tasks_done = 0;
            $streak->timecreated      = time();
            $streak->timemodified     = time();
            $streak->id = $DB->insert_record('local_dailystreak_streak', $streak);
        }

        return $streak;
    }

    /**
     * Update streak user setelah berhasil mengerjakan soal hari ini.
     *
     * Logika streak:
     *   - Jika user aktif hari ini → tidak berubah (sudah dihitung)
     *   - Jika user aktif kemarin → streak +1
     *   - Jika user tidak aktif kemarin → streak reset ke 1
     *
     * @param int $userid
     * @param int $courseid
     * @return object  Streak record yang telah diperbarui
     */
    public static function update_streak(int $userid, int $courseid): object {
        global $DB;

        $streak   = self::get_or_create_streak($userid, $courseid);
        $today    = self::get_day_start(time());   // Unix timestamp awal hari ini (00:00:00)
        $yesterday = $today - DAYSECS;              // Unix timestamp awal kemarin

        // Jika sudah aktif hari ini, tidak perlu update
        if ($streak->last_active_day == $today) {
            return $streak;
        }

        // Cek apakah user aktif kemarin (streak bisa dilanjutkan)
        if ($streak->last_active_day == $yesterday) {
            $streak->current_streak++;
        } else {
            // Tidak aktif kemarin → reset streak
            $streak->current_streak = 1;
        }

        // Update longest streak jika current lebih panjang
        if ($streak->current_streak > $streak->longest_streak) {
            $streak->longest_streak = $streak->current_streak;
        }

        $streak->last_active_day   = $today;
        $streak->total_tasks_done += 1;
        $streak->timemodified      = time();

        $DB->update_record('local_dailystreak_streak', $streak);

        return $streak;
    }

    /**
     * Mengambil Unix timestamp awal hari (00:00:00) dari timestamp tertentu.
     *
     * @param int $timestamp  Unix timestamp (default: now)
     * @return int            Unix timestamp awal hari
     */
    public static function get_day_start(int $timestamp): int {
        return mktime(0, 0, 0,
            date('n', $timestamp),
            date('j', $timestamp),
            date('Y', $timestamp)
        );
    }

    /**
     * Cek apakah user sudah mengerjakan soal pada hari ini.
     *
     * @param int $userid
     * @param int $courseid
     * @return bool
     */
    public static function has_user_completed_today(int $userid, int $courseid): bool {
        global $DB;

        $today_start = self::get_day_start(time());
        $today_end   = $today_start + DAYSECS;

        return $DB->record_exists_sql(
            "SELECT id FROM {local_dailystreak_attempts} a
             JOIN {local_dailystreak_tasks} t ON t.id = a.taskid
             WHERE a.userid = :userid
               AND a.courseid = :courseid
               AND a.timeattempt >= :today_start
               AND a.timeattempt < :today_end",
            [
                'userid'      => $userid,
                'courseid'    => $courseid,
                'today_start' => $today_start,
                'today_end'   => $today_end,
            ]
        );
    }

    /**
     * Ambil semua soal yang tersedia untuk hari ini di sebuah course.
     *
     * @param int $courseid
     * @return array  Array of task records
     */
    public static function get_todays_tasks(int $courseid): array {
        global $DB;

        $today_start = self::get_day_start(time());
        $today_end   = $today_start + DAYSECS;

        return $DB->get_records_sql(
            "SELECT t.* FROM {local_dailystreak_tasks} t
             WHERE t.courseid = :courseid
               AND t.taskdate >= :today_start
               AND t.taskdate < :today_end
             ORDER BY t.id ASC",
            [
                'courseid'    => $courseid,
                'today_start' => $today_start,
                'today_end'   => $today_end,
            ]
        );
    }

    /**
     * Simpan jawaban user untuk sebuah soal.
     *
     * @param int    $userid
     * @param int    $taskid
     * @param int    $courseid
     * @param string $useranswer  Jawaban yang dipilih user
     * @return object             Attempt record yang baru dibuat
     * @throws \moodle_exception  Jika user sudah pernah attempt soal ini
     */
    public static function submit_answer(int $userid, int $taskid, int $courseid, string $useranswer): object {
        global $DB;

        // Cek apakah sudah pernah attempt
        if ($DB->record_exists('local_dailystreak_attempts', ['userid' => $userid, 'taskid' => $taskid])) {
            throw new \moodle_exception('already_attempted', 'local_dailystreak');
        }

        // Ambil soal untuk cek jawaban
        $task = $DB->get_record('local_dailystreak_tasks', ['id' => $taskid], '*', MUST_EXIST);

        // Tentukan apakah jawaban benar
        $iscorrect = (strtoupper(trim($useranswer)) === strtoupper(trim($task->answer))) ? 1 : 0;

        // Simpan attempt
        $attempt              = new \stdClass();
        $attempt->userid      = $userid;
        $attempt->taskid      = $taskid;
        $attempt->courseid    = $courseid;
        $attempt->useranswer  = $useranswer;
        $attempt->iscorrect   = $iscorrect;
        $attempt->timeattempt = time();
        $attempt->id = $DB->insert_record('local_dailystreak_attempts', $attempt);

        // Update streak user
        self::update_streak($userid, $courseid);

        return $attempt;
    }

    /**
     * Ambil statistik streak untuk ditampilkan di leaderboard/dashboard.
     *
     * @param int $courseid
     * @param int $limit    Jumlah user teratas yang ditampilkan (default 10)
     * @return array
     */
    public static function get_leaderboard(int $courseid, int $limit = 10): array {
        global $DB;

        return $DB->get_records_sql(
            "SELECT s.*, u.firstname, u.lastname, u.picture
             FROM {local_dailystreak_streak} s
             JOIN {user} u ON u.id = s.userid
             WHERE s.courseid = :courseid
             ORDER BY s.current_streak DESC, s.total_tasks_done DESC
             LIMIT :lim",
            ['courseid' => $courseid, 'lim' => $limit]
        );
    }
}
