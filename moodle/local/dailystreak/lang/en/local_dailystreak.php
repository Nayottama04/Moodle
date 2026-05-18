<?php
/**
 * Language strings untuk plugin local_dailystreak (Bahasa Indonesia/English).
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// ── Info Plugin ─────────────────────────────────────────────────────────────
$string['pluginname'] = 'Daily Activity & Streak';

// ── Admin Settings ──────────────────────────────────────────────────────────
$string['gemini_heading']         = 'Konfigurasi Gemini AI API';
$string['gemini_heading_desc']    = 'Isi API Key dari Google AI Studio untuk mengaktifkan generate soal otomatis.';
$string['gemini_api_key']         = 'Gemini API Key';
$string['gemini_api_key_desc']    = 'Masukkan API Key dari https://aistudio.google.com/ (ganti "API GEMINI" dengan key asli Anda).';
$string['gemini_model']           = 'Model Gemini';
$string['gemini_model_desc']      = 'Pilih model Gemini yang akan digunakan untuk generate soal.';

$string['activity_heading']       = 'Konfigurasi Daily Activity';
$string['activity_heading_desc']  = 'Atur parameter untuk soal harian dan streak.';
$string['questions_per_day']      = 'Jumlah Soal per Hari';
$string['questions_per_day_desc'] = 'Berapa soal yang akan di-generate Gemini untuk setiap resource per hari.';
$string['reset_hour']             = 'Jam Reset Streak (0-23)';
$string['reset_hour_desc']        = 'Jam berapa streak direset setiap harinya (format 24 jam, default: 0 = tengah malam).';
$string['max_freeze']             = 'Hari Toleransi Streak';
$string['max_freeze_desc']        = 'Berapa hari user boleh tidak aktif tanpa streak hilang (0 = tidak ada toleransi).';

// ── Halaman Admin Resource ──────────────────────────────────────────────────
$string['manage_resources']       = 'Kelola Materi & Generate Soal';
$string['add_resource']           = 'Tambah Materi Baru';
$string['resource_title']         = 'Judul Materi';
$string['resource_content']       = 'Isi Materi';
$string['save_resource']          = 'Simpan Materi';
$string['existing_resources']     = 'Daftar Materi yang Sudah Ada';
$string['no_resources']           = 'Belum ada materi. Tambahkan materi terlebih dahulu.';
$string['generate_tasks']         = 'Generate Soal dengan Gemini AI';
$string['confirm_generate']       = 'Generate soal dari materi ini menggunakan Gemini AI? Soal akan tersedia mulai besok.';
$string['confirm_delete']         = 'Hapus materi ini? Semua soal terkait juga akan dihapus.';
$string['delete']                 = 'Hapus';
$string['resource_saved']         = 'Materi berhasil disimpan!';
$string['resource_deleted']       = 'Materi dan soal terkait berhasil dihapus.';
$string['tasks_generated_success']= '{$a} soal berhasil di-generate dan dijadwalkan untuk besok.';
$string['tasks_generated_error']  = 'Gagal generate soal dari Gemini AI';

// ── Halaman Daily Activity ──────────────────────────────────────────────────
$string['daily_activity']         = 'Aktivitas Harian';
$string['todays_tasks']           = 'Soal Hari Ini';
$string['no_tasks_today']         = 'Belum ada soal untuk hari ini. Silakan cek kembali nanti atau hubungi instruktur.';
$string['submit_answers']         = 'Kirim Jawaban';
$string['already_done_today']     = 'Kamu sudah mengerjakan soal hari ini! Kembali besok untuk melanjutkan streak.';

// ── Streak ──────────────────────────────────────────────────────────────────
$string['current_streak']         = 'Streak Saat Ini';
$string['longest_streak']         = 'Streak Terpanjang';
$string['total_done']             = 'Total Dikerjakan';
$string['days']                   = 'hari';

// ── Leaderboard ─────────────────────────────────────────────────────────────
$string['leaderboard']            = 'Papan Peringkat';
$string['view_leaderboard']       = 'Lihat Papan Peringkat';
$string['no_streaks_yet']         = 'Belum ada data streak. Mulai kerjakan soal hari ini!';

// ── Error Messages ──────────────────────────────────────────────────────────
$string['apikey_not_configured']  = 'API Key Gemini belum dikonfigurasi.';
$string['already_attempted']      = 'Kamu sudah menjawab soal ini.';
$string['gemini_api_error']       = 'Gagal menghubungi Gemini API.';
$string['gemini_json_decode_error']= 'Gagal memproses response dari Gemini.';
$string['gemini_empty_response']  = 'Gemini tidak mengembalikan jawaban.';
$string['gemini_invalid_format']  = 'Format soal dari Gemini tidak sesuai.';
