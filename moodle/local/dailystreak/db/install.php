<?php
/**
 * Install script untuk local_dailystreak.
 *
 * Fungsi ini dipanggil otomatis oleh Moodle saat plugin pertama kali diinstall.
 * Nama fungsi HARUS: xmldb_[component]_install()
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Fungsi install wajib dipanggil Moodle saat upgrade/install plugin.
 * Biarkan kosong jika tidak ada logika khusus saat install.
 */
function xmldb_local_dailystreak_install() {
    // Tidak ada logika tambahan saat install.
    // Tabel dibuat otomatis oleh Moodle dari install.xml.
    return true;
}
