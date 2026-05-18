<?php
/**
 * Service class untuk integrasi dengan Google Gemini AI API.
 *
 * Class ini bertanggung jawab untuk:
 *   - Mengirim konten materi (resource) ke Gemini
 *   - Meminta Gemini membuat soal pilihan ganda / essay
 *   - Parsing dan validasi response dari Gemini
 *
 * Cara pakai:
 *   $service = new \local_dailystreak\gemini_service();
 *   $tasks = $service->generate_tasks_from_resource($resource, 5);
 *
 * @package    local_dailystreak
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dailystreak;

defined('MOODLE_INTERNAL') || die();

class gemini_service {

    /** @var string Gemini API endpoint base URL */
    const API_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models/';

    /** @var string API key dari konfigurasi plugin */
    private $api_key;

    /** @var string Model Gemini yang dipakai */
    private $model;

    /**
     * Constructor - membaca konfigurasi API dari Moodle admin settings.
     */
    public function __construct() {
        // Ambil API key dari admin settings (yang diisi di halaman Settings plugin)
        // Nilai default 'API GEMINI' adalah placeholder - harus diganti dengan key asli
        $this->api_key = get_config('local_dailystreak', 'gemini_api_key');
        $this->model   = get_config('local_dailystreak', 'gemini_model') ?: 'gemini-pro';
    }

    /**
     * Generate soal harian dari sebuah resource menggunakan Gemini AI.
     *
     * @param object $resource  Record dari tabel local_dailystreak_resources
     * @param int    $count     Jumlah soal yang ingin dibuat (default 5)
     * @param string $tasktype  Jenis soal: 'mcq' (pilihan ganda) atau 'essay'
     * @return array            Array of task objects yang siap disimpan ke DB
     * @throws \moodle_exception Jika API gagal atau response tidak valid
     */
    public function generate_tasks_from_resource(object $resource, int $count = 5, string $tasktype = 'mcq'): array {
        if (empty($this->api_key) || $this->api_key === 'API GEMINI') {
            throw new \moodle_exception('apikey_not_configured', 'local_dailystreak',
                '', null, 'Harap isi Gemini API Key di Settings plugin terlebih dahulu.');
        }

        // Buat prompt yang dikirim ke Gemini
        $prompt = $this->build_prompt($resource->content, $count, $tasktype);

        // Panggil Gemini API
        $raw_response = $this->call_gemini_api($prompt);

        // Parse JSON response menjadi array task
        $tasks = $this->parse_gemini_response($raw_response, $tasktype);

        return $tasks;
    }

    /**
     * Membuat prompt yang akan dikirim ke Gemini.
     *
     * @param string $content   Isi materi dari resource
     * @param int    $count     Jumlah soal
     * @param string $tasktype  Jenis soal
     * @return string           Prompt lengkap
     */
    private function build_prompt(string $content, int $count, string $tasktype): string {
        if ($tasktype === 'mcq') {
            return <<<PROMPT
Kamu adalah asisten pendidikan. Berdasarkan materi berikut, buatlah {$count} soal pilihan ganda dalam Bahasa Indonesia.

MATERI:
{$content}

INSTRUKSI:
- Buat tepat {$count} soal pilihan ganda
- Setiap soal memiliki 4 pilihan jawaban (A, B, C, D)
- Sertakan kunci jawaban dan penjelasan singkat
- Soal harus relevan dengan materi di atas
- Tingkat kesulitan: sedang

PENTING: Jawab HANYA dengan format JSON berikut (tidak ada teks lain di luar JSON):
[
  {
    "question": "Teks pertanyaan",
    "options": {
      "A": "Pilihan A",
      "B": "Pilihan B",
      "C": "Pilihan C",
      "D": "Pilihan D"
    },
    "answer": "A",
    "explanation": "Penjelasan mengapa A adalah jawaban yang benar"
  }
]
PROMPT;
        } else {
            return <<<PROMPT
Kamu adalah asisten pendidikan. Berdasarkan materi berikut, buatlah {$count} soal essay dalam Bahasa Indonesia.

MATERI:
{$content}

INSTRUKSI:
- Buat tepat {$count} soal uraian/essay
- Setiap soal harus mendorong pemahaman konsep
- Sertakan kunci jawaban/poin-poin utama yang diharapkan

PENTING: Jawab HANYA dengan format JSON berikut (tidak ada teks lain di luar JSON):
[
  {
    "question": "Teks pertanyaan essay",
    "options": null,
    "answer": "Kunci jawaban / poin-poin yang diharapkan",
    "explanation": "Penjelasan tambahan untuk pengajar"
  }
]
PROMPT;
        }
    }

    /**
     * Memanggil Gemini REST API menggunakan cURL.
     *
     * @param string $prompt  Prompt yang dikirim ke Gemini
     * @return string         Raw JSON response dari Gemini
     * @throws \moodle_exception Jika request gagal
     */
    private function call_gemini_api(string $prompt): string {
        $url = self::API_BASE_URL . $this->model . ':generateContent?key=' . $this->api_key;

        // Request body sesuai Gemini API format
        $body = json_encode([
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature'     => 0.7,   // Kreativitas (0=deterministik, 1=sangat kreatif)
                'maxOutputTokens' => 4096,  // Maksimum token output
                'topP'            => 0.95,
                'topK'            => 64,
            ],
            'safetySettings' => [
                ['category' => 'HARM_CATEGORY_HARASSMENT',        'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_HATE_SPEECH',       'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE'],
            ],
        ]);

        // Gunakan Moodle curl helper agar mengikuti proxy/ssl setting Moodle
        $curl = new \curl();
        $curl->setopt([
            'CURLOPT_RETURNTRANSFER' => true,
            'CURLOPT_POST'           => true,
            'CURLOPT_POSTFIELDS'     => $body,
            'CURLOPT_HTTPHEADER'     => ['Content-Type: application/json'],
            'CURLOPT_TIMEOUT'        => 60,  // Timeout 60 detik
        ]);

        $response = $curl->post($url, $body);
        $http_code = $curl->get_info()['http_code'] ?? 0;

        if ($curl->get_errno() || $http_code !== 200) {
            $error_info = $curl->error ?? "HTTP Code: {$http_code}";
            throw new \moodle_exception('gemini_api_error', 'local_dailystreak',
                '', null, "Gemini API Error: {$error_info}. Response: " . substr($response, 0, 500));
        }

        return $response;
    }

    /**
     * Parsing response JSON dari Gemini menjadi array task.
     *
     * @param string $raw_response  Raw JSON string dari Gemini API
     * @param string $tasktype      Jenis soal
     * @return array                Array task objects
     * @throws \moodle_exception Jika parsing gagal
     */
    private function parse_gemini_response(string $raw_response, string $tasktype): array {
        // Decode response Gemini
        $data = json_decode($raw_response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \moodle_exception('gemini_json_decode_error', 'local_dailystreak',
                '', null, 'Gagal decode response Gemini: ' . json_last_error_msg());
        }

        // Ambil teks dari struktur response Gemini
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (empty($text)) {
            throw new \moodle_exception('gemini_empty_response', 'local_dailystreak',
                '', null, 'Gemini tidak mengembalikan teks. Response: ' . $raw_response);
        }

        // Bersihkan kemungkinan markdown code block dari Gemini (```json ... ```)
        $text = preg_replace('/^```json\s*/i', '', trim($text));
        $text = preg_replace('/\s*```$/', '', $text);

        // Parse JSON soal dari Gemini
        $questions = json_decode($text, true);

        if (!is_array($questions)) {
            throw new \moodle_exception('gemini_invalid_format', 'local_dailystreak',
                '', null, 'Format soal dari Gemini tidak valid. Text: ' . substr($text, 0, 500));
        }

        // Normalisasi setiap soal menjadi object standar
        $tasks = [];
        foreach ($questions as $q) {
            $task = new \stdClass();
            $task->question    = clean_text($q['question'] ?? '', FORMAT_PLAIN);
            $task->options     = isset($q['options']) ? json_encode($q['options']) : null;
            $task->answer      = clean_text($q['answer'] ?? '', FORMAT_PLAIN);
            $task->explanation = clean_text($q['explanation'] ?? '', FORMAT_PLAIN);
            $task->tasktype    = $tasktype;
            $tasks[] = $task;
        }

        return $tasks;
    }
}
