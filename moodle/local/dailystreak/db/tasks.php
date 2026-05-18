<?php
/**
 * Definisi Scheduled Tasks (Cron) untuk plugin local_dailystreak.
 *
 * Task ini terdaftar di Moodle Cron Manager dan bisa diatur jadwalnya
 * melalui Admin → Server → Scheduled Tasks.
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        // Nama class task (harus ada di classes/task/)
        'classname'  => 'local_dailystreak\task\generate_daily_tasks',

        // Nama yang ditampilkan di antarmuka admin
        'blocking'   => 0,

        // Format cron: menit jam hari-bulan bulan hari-minggu
        // "0 20 * * *" = setiap hari jam 20:00 (8 malam)
        // Soal untuk besok dibuat malam ini, siap dipakai besok pagi.
        'minute'     => '0',
        'hour'       => '20',
        'day'        => '*',
        'month'      => '*',
        'dayofweek'  => '*',

        // Aktif secara default
        'disabled'   => 0,
    ],
];
