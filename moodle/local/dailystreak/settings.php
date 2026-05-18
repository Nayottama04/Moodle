<?php
/**
 * Plugin settings (Admin configuration page).
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_dailystreak', get_string('pluginname', 'local_dailystreak'));
    $ADMIN->add('localplugins', $settings);

    // ============================================================
    // GEMINI API SETTINGS
    // ============================================================
    $settings->add(new admin_setting_heading(
        'local_dailystreak/gemini_heading',
        get_string('gemini_heading', 'local_dailystreak'),
        get_string('gemini_heading_desc', 'local_dailystreak')
    ));

    // Gemini API Key
    $settings->add(new admin_setting_configpasswordunmask(
        'local_dailystreak/gemini_api_key',
        get_string('gemini_api_key', 'local_dailystreak'),
        get_string('gemini_api_key_desc', 'local_dailystreak'),
        'API GEMINI'  // <-- GANTI NILAI INI DENGAN API KEY ASLI ANDA
    ));

    // Gemini Model Selection
    $settings->add(new admin_setting_configselect(
        'local_dailystreak/gemini_model',
        get_string('gemini_model', 'local_dailystreak'),
        get_string('gemini_model_desc', 'local_dailystreak'),
        'gemini-pro',
        [
            'gemini-pro'        => 'Gemini Pro',
            'gemini-1.5-pro'    => 'Gemini 1.5 Pro',
            'gemini-1.5-flash'  => 'Gemini 1.5 Flash',
        ]
    ));

    // ============================================================
    // DAILY ACTIVITY SETTINGS
    // ============================================================
    $settings->add(new admin_setting_heading(
        'local_dailystreak/activity_heading',
        get_string('activity_heading', 'local_dailystreak'),
        get_string('activity_heading_desc', 'local_dailystreak')
    ));

    // Number of questions per day
    $settings->add(new admin_setting_configtext(
        'local_dailystreak/questions_per_day',
        get_string('questions_per_day', 'local_dailystreak'),
        get_string('questions_per_day_desc', 'local_dailystreak'),
        5,
        PARAM_INT
    ));

    // Streak reset time (hour of day, 0-23)
    $settings->add(new admin_setting_configtext(
        'local_dailystreak/reset_hour',
        get_string('reset_hour', 'local_dailystreak'),
        get_string('reset_hour_desc', 'local_dailystreak'),
        0,
        PARAM_INT
    ));

    // Maximum streak freeze (days user can miss without losing streak)
    $settings->add(new admin_setting_configtext(
        'local_dailystreak/max_freeze',
        get_string('max_freeze', 'local_dailystreak'),
        get_string('max_freeze_desc', 'local_dailystreak'),
        0,
        PARAM_INT
    ));
}
