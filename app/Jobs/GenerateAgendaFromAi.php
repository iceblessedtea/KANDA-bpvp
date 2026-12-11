<?php

namespace App\Jobs;

use App\Models\AiRequest;
use App\Services\Ai\AiAgendaCreator;
use App\Services\Ai\GroqException;
use App\Services\Ai\GroqService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateAgendaFromAi implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public int $aiRequestId) {}

    public function handle(GroqService $groq, AiAgendaCreator $creator): void
    {
        $aiRequest = AiRequest::query()->with('user')->find($this->aiRequestId);
        if (! $aiRequest || ! $aiRequest->user || $aiRequest->isFinished()) {
            return;
        }

        $aiRequest->forceFill(['status' => AiRequest::PROCESSING, 'error' => null])->save();

        try {
            $sections = [];

            if (filled($aiRequest->input_text)) {
                $sections[] = "=== CATATAN TEKS ===\n".trim((string) $aiRequest->input_text);
            }

            $disk = Storage::disk('local');
            $imagePaths = [];

            foreach ($aiRequest->files ?? [] as $file) {
                $path = (string) ($file['path'] ?? '');
                if ($path === '' || ! $disk->exists($path)) {
                    continue;
                }

                $type = (string) ($file['type'] ?? '');
                $absPath = $disk->path($path);

                if ($type === 'audio') {
                    $transcript = $groq->transcribeAudio($absPath, (string) ($file['name'] ?? basename($path)));
                    if ($transcript !== '') {
                        $sections[] = "=== TRANSKRIPSI SUARA ===\n".$transcript;
                    }
                } elseif ($type === 'image') {
                    $imagePaths[] = $absPath;
                }
            }

            if ($imagePaths !== []) {
                $ocr = $groq->extractTextFromImages($imagePaths);
                if ($ocr !== '') {
                    $sections[] = "=== TEKS DARI GAMBAR ===\n".$ocr;
                }
            }

            if ($sections === []) {
                $aiRequest->forceFill([
                    'status' => AiRequest::FAILED,
                    'error' => 'Tidak ada informasi teks yang berhasil dibaca dari bahan yang diunggah.',
                ])->save();
                $this->cleanupFiles($aiRequest);

                return;
            }

            $material = implode("\n\n", $sections);
            $nowWita = Carbon::now('Asia/Makassar')->format('Y-m-d H:i');
            $extracted = $groq->extractAgenda($material, $nowWita);

            $agenda = $creator->create($aiRequest->user, $extracted);

            $aiRequest->forceFill([
                'status' => AiRequest::DONE,
                'agenda_id' => $agenda->id,
                'error' => null,
            ])->save();

            $this->cleanupFiles($aiRequest);
        } catch (GroqException $e) {
            $isQueued = $this->job !== null && $this->job->getConnectionName() !== 'sync';
            if ($e->isRateLimited() && $isQueued && $this->attempts() < $this->tries) {
                $this->release($e->retryAfterSeconds ?? 30);

                return;
            }

            $aiRequest->forceFill([
                'status' => AiRequest::FAILED,
                'error' => $e->getMessage(),
            ])->save();
            $this->cleanupFiles($aiRequest);
        } catch (Throwable $e) {
            report($e);

            $aiRequest->forceFill([
                'status' => AiRequest::FAILED,
                'error' => 'Terjadi kesalahan saat memproses bahan dengan AI. Silakan coba lagi.',
            ])->save();
            $this->cleanupFiles($aiRequest);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $aiRequest = AiRequest::query()->find($this->aiRequestId);
        if (! $aiRequest) {
            return;
        }

        if (! $aiRequest->isFinished()) {
            $aiRequest->forceFill([
                'status' => AiRequest::FAILED,
                'error' => $exception?->getMessage() ?: 'Proses AI gagal dijalankan.',
            ])->save();
        }

        $this->cleanupFiles($aiRequest);
    }

    private function cleanupFiles(AiRequest $aiRequest): void
    {
        $disk = Storage::disk('local');
        foreach ($aiRequest->files ?? [] as $file) {
            $path = (string) ($file['path'] ?? '');
            if ($path !== '' && $disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }
}
