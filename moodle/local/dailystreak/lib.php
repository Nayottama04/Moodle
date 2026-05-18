<?php
/**
 * Plugin library – berisi hook callback untuk integrasi dengan Moodle core.
 *
 * Hook yang diimplementasikan:
 *   - local_dailystreak_extend_navigation: menambahkan menu di navigation block
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Menambahkan link "Daily Activity" ke navigasi course.
 *
 * Setelah plugin diinstall, user akan melihat link "Daily Activity" di
 * bagian navigasi course mereka.
 *
 * @param global_navigation $nav  Objek navigasi Moodle
 */
function local_dailystreak_extend_navigation(global_navigation $nav): void {
    global $PAGE, $COURSE, $USER;

    // Hanya tampilkan di halaman course
    if ($COURSE->id == SITEID) {
        return;
    }

    $context = context_course::instance($COURSE->id);

    // Link untuk semua user yang login di course
    if (isloggedin() && !isguestuser() && is_enrolled($context, $USER->id)) {
        $coursenode = $nav->find($COURSE->id, navigation_node::TYPE_COURSE);
        if ($coursenode) {
            // Link Daily Activity untuk mahasiswa
            $coursenode->add(
                '🔥 ' . get_string('daily_activity', 'local_dailystreak'),
                new moodle_url('/local/dailystreak/daily_activity.php', ['courseid' => $COURSE->id]),
                navigation_node::TYPE_CUSTOM,
                null,
                'dailyactivity_' . $COURSE->id
            );

            // Link Leaderboard untuk semua user
            $coursenode->add(
                '🏆 ' . get_string('leaderboard', 'local_dailystreak'),
                new moodle_url('/local/dailystreak/leaderboard.php', ['courseid' => $COURSE->id]),
                navigation_node::TYPE_CUSTOM
            );

            // Link Manage Resources khusus admin/teacher
            if (has_capability('moodle/course:manageactivities', $context)) {
                $coursenode->add(
                    '⚙️ Kelola Materi (AI)',
                    new moodle_url('/local/dailystreak/admin_resources.php', ['courseid' => $COURSE->id]),
                    navigation_node::TYPE_CUSTOM
                );
            }
        }
    }
}
