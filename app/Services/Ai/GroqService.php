<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class GroqService
{
    public function isConfigured(): bool
    {
        return filled(config('ai.groq.key'));
    }

    public function transcribeAudio(string $absolutePath, string $filename): string
    {
        $this->ensureConfigured();

        $contents = file_get_contents($absolutePath);
        if ($contents === false) {
            throw new GroqException('File audio tidak dapat dibaca.');
        }

        $response = Http::withToken($this->apiKey())
            ->timeout($this->timeout())
            ->attach('file', $contents, $filename)
            ->post($this->baseUrl().'/audio/transcriptions', [
                'model' => config('ai.groq.stt_model'),
                'language' => 'id',
                'response_format' => 'json',
            ]);

        $this->throwIfFailed($response, 'Transkripsi audio gagal');

        return trim((string) $response->json('text', ''));
    }

    public function extractTextFromImage(string $absolutePath): string
    {
        $this->ensureConfigured();

        $dataUrl = $this->encodeImageAsDataUrl($absolutePath);

        $response = Http::withToken($this->apiKey())
            ->timeout($this->timeout())
            ->post($this->baseUrl().'/chat/completions', [
                'model' => config('ai.groq.vision_model'),
                'temperature' => 0.1,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => 'Salin seluruh teks dan informasi penting dari gambar ini dalam bahasa Indonesia secara akurat (judul, tanggal, waktu, lokasi, nama perusahaan, kontak, posisi lowongan, kuota, kualifikasi, batas waktu, atau poin rapat). Tulis apa adanya tanpa mengarang.',
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => ['url' => $dataUrl],
                            ],
                        ],
                    ],
                ],
            ]);

        $this->throwIfFailed($response, 'Pembacaan gambar gagal');

        return trim((string) $response->json('choices.0.message.content', ''));
    }

    /**
     * @return array<string, mixed>
     */
    public function extractAgenda(string $material, string $referenceNowWita): array
    {
        $this->ensureConfigured();

        $maxChars = (int) config('ai.limits.max_material_chars', 10000);
        $trimmedMaterial = Str::limit(trim($material), $maxChars, '');

        $systemPrompt = implode("\n", [
            'Anda adalah asisten pencatat agenda harian BPVP Kendari (Balai Pelatihan Vokasi dan Produktivitas Kendari).',
            'Ekstrak bahan yang diberikan pengguna ke dalam JSON sesuai skema.',
            "Waktu saat ini (WITA / Asia/Makassar): {$referenceNowWita}.",
            'Aturan:',
            '- Tentukan form_type: "rapat" untuk rapat/notulensi, "tamu" untuk kunjungan tamu/perusahaan/rekrutmen/lowongan kerja, "lainnya" untuk kegiatan lain.',
            '- Format started_at dan ended_at: "YYYY-MM-DD HH:MM" (WITA). Jika tidak disebut, isi null.',
            '- Format deadline lowongan: "YYYY-MM-DD". Jika tidak disebut, isi null.',
            '- Jangan mengarang informasi yang tidak ada di bahan; isi null jika tidak tersedia.',
            '- Gunakan bahasa Indonesia yang rapi dan ringkas.',
        ]);

        $response = Http::withToken($this->apiKey())
            ->timeout($this->timeout())
            ->post($this->baseUrl().'/chat/completions', [
                'model' => config('ai.groq.text_model'),
                'temperature' => 0.1,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $trimmedMaterial],
                ],
                'response_format' => [
                    'type' => 'json_schema',
                    'json_schema' => [
                        'name' => 'kanda_agenda',
                        'strict' => true,
                        'schema' => $this->agendaJsonSchema(),
                    ],
                ],
            ]);

        $this->throwIfFailed($response, 'Ekstraksi agenda gagal');

        $content = (string) $response->json('choices.0.message.content', '');
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new GroqException('Respons AI tidak berupa JSON yang valid.');
        }

        return $decoded;
    }

    private function encodeImageAsDataUrl(string $absolutePath): string
    {
        $maxSide = (int) config('ai.limits.image_max_side', 1600);
        $manager = new ImageManager(new Driver, autoOrientation: true);
        $image = $manager->read($absolutePath);
        $image->scaleDown(width: $maxSide, height: $maxSide);

        $encoded = (string) $image->toJpeg(quality: 82);

        return 'data:image/jpeg;base64,'.base64_encode($encoded);
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new GroqException('GROQ_API_KEY belum dikonfigurasi di server.');
        }
    }

    private function apiKey(): string
    {
        return (string) config('ai.groq.key');
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('ai.groq.base_url'), '/');
    }

    private function timeout(): int
    {
        return (int) config('ai.groq.timeout', 120);
    }

    private function throwIfFailed(Response $response, string $prefix): void
    {
        if ($response->successful()) {
            return;
        }

        $status = $response->status();
        $apiMessage = (string) ($response->json('error.message') ?? $response->body());
        $retryAfter = $response->header('Retry-After');
        $retrySeconds = is_numeric($retryAfter) ? (int) $retryAfter : null;

        if ($status === 429) {
            throw new GroqException(
                'Batas permintaan Groq tercapai. Silakan coba lagi beberapa saat lagi.',
                429,
                $retrySeconds ?? 30,
            );
        }

        throw new GroqException(
            sprintf('%s (HTTP %d): %s', $prefix, $status, Str::limit(trim($apiMessage), 200)),
            $status,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function agendaJsonSchema(): array
    {
        $nullableString = ['type' => ['string', 'null']];

        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => [
                'form_type',
                'title',
                'location',
                'started_at',
                'ended_at',
                'meeting',
                'guest',
                'vacancies',
                'other',
            ],
            'properties' => [
                'form_type' => [
                    'type' => 'string',
                    'enum' => ['rapat', 'tamu', 'lainnya'],
                ],
                'title' => $nullableString,
                'location' => $nullableString,
                'started_at' => $nullableString,
                'ended_at' => $nullableString,
                'meeting' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => ['chairperson', 'participants', 'discussion', 'decisions', 'follow_ups'],
                    'properties' => [
                        'chairperson' => $nullableString,
                        'participants' => $nullableString,
                        'discussion' => $nullableString,
                        'decisions' => $nullableString,
                        'follow_ups' => $nullableString,
                    ],
                ],
                'guest' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => [
                        'company_name',
                        'representative_name',
                        'representative_contact',
                        'representative_position',
                        'purpose',
                        'has_job_vacancy',
                    ],
                    'properties' => [
                        'company_name' => $nullableString,
                        'representative_name' => $nullableString,
                        'representative_contact' => $nullableString,
                        'representative_position' => $nullableString,
                        'purpose' => $nullableString,
                        'has_job_vacancy' => ['type' => 'boolean'],
                    ],
                ],
                'vacancies' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['position', 'quota', 'qualifications', 'work_location', 'deadline'],
                        'properties' => [
                            'position' => ['type' => 'string'],
                            'quota' => ['type' => 'integer'],
                            'qualifications' => ['type' => 'string'],
                            'work_location' => $nullableString,
                            'deadline' => $nullableString,
                        ],
                    ],
                ],
                'other' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => ['description', 'result'],
                    'properties' => [
                        'description' => $nullableString,
                        'result' => $nullableString,
                    ],
                ],
            ],
        ];
    }
}
