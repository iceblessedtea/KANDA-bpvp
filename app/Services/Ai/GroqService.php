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
        return filled($this->apiKey());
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
                'model' => trim((string) config('ai.groq.stt_model')),
                'language' => 'id',
                'response_format' => 'json',
            ]);

        $this->throwIfFailed($response, 'Transkripsi audio gagal');

        return trim((string) $response->json('text', ''));
    }

    public function extractTextFromImage(string $absolutePath): string
    {
        return $this->extractTextFromImages([$absolutePath]);
    }

    /**
     * Ekstrak teks dari 1–3 gambar sekaligus dalam satu panggilan vision agar hemat kuota & cepat.
     *
     * @param  array<int, string>  $absolutePaths
     */
    public function extractTextFromImages(array $absolutePaths): string
    {
        $this->ensureConfigured();

        if ($absolutePaths === []) {
            return '';
        }

        $content = [
            [
                'type' => 'text',
                'text' => 'Salin teks penting dari gambar secara ringkas (judul, tanggal, jam, lokasi, perusahaan, kontak, lowongan, poin rapat). Jangan mengarang.',
            ],
        ];

        foreach ($absolutePaths as $path) {
            $content[] = [
                'type' => 'image_url',
                'image_url' => ['url' => $this->encodeImageAsDataUrl($path)],
            ];
        }

        $response = Http::withToken($this->apiKey())
            ->timeout($this->timeout())
            ->post($this->baseUrl().'/chat/completions', [
                'model' => trim((string) config('ai.groq.vision_model')),
                'temperature' => 0,
                'reasoning_effort' => 'none',
                'max_completion_tokens' => 900,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $content,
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

        $maxChars = (int) config('ai.limits.max_material_chars', 6000);
        $trimmedMaterial = Str::limit(trim($material), $maxChars, '');

        $systemPrompt = "Asisten agenda BPVP Kendari. Waktu WITA: {$referenceNowWita}. "
            .'Ekstrak bahan ke JSON sesuai skema. '
            .'form_type: "rapat" (notulensi/rapat), "tamu" (kunjungan perusahaan/lowongan), atau "lainnya". '
            .'started_at/ended_at: "YYYY-MM-DD HH:MM" WITA atau null. deadline: "YYYY-MM-DD" atau null. '
            .'Isi null jika tidak ada di bahan; jangan mengarang. Bahasa Indonesia ringkas.';

        $response = Http::withToken($this->apiKey())
            ->timeout($this->timeout())
            ->post($this->baseUrl().'/chat/completions', [
                'model' => trim((string) config('ai.groq.text_model')),
                'temperature' => 0,
                'reasoning_effort' => 'low',
                'max_completion_tokens' => 1200,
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
        $maxSide = (int) config('ai.limits.image_max_side', 1024);
        $manager = new ImageManager(new Driver, autoOrientation: true);
        $image = $manager->read($absolutePath);
        $image->scaleDown(width: $maxSide, height: $maxSide);

        $encoded = (string) $image->toJpeg(quality: 75);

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
        return trim((string) config('ai.groq.key'));
    }

    private function baseUrl(): string
    {
        return rtrim(trim((string) config('ai.groq.base_url')), '/');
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
        $retrySeconds = is_numeric($retryAfter) ? max(15, min(65, (int) $retryAfter)) : 30;

        if ($status === 429) {
            throw new GroqException(
                'Batas permintaan Groq tercapai. Silakan coba lagi dalam 1 menit.',
                429,
                $retrySeconds,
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
