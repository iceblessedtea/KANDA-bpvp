<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\AgendaDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AgendaDocumentService
{
    public const MAX_DOCUMENTS_PER_BATCH = 5;

    public const MAX_DOCUMENTS_PER_AGENDA = 10;

    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt'];

    public const STORAGE_DISK = 'local';

    /**
     * Store multiple uploaded documents safely on private storage.
     * Cleans up any written files if an error occurs mid-batch.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{documents: array<int, AgendaDocument>, writtenPaths: array<int, string>}
     */
    public function storeMany(Agenda $agenda, User $uploader, array $files): array
    {
        $writtenPaths = [];
        $documents = [];

        try {
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                [$document, $path] = $this->storeSingle($agenda, $uploader, $file);
                $documents[] = $document;
                $writtenPaths[] = $path;
            }
        } catch (Throwable $e) {
            $this->cleanupFiles($writtenPaths);
            throw $e;
        }

        return [
            'documents' => $documents,
            'writtenPaths' => $writtenPaths,
        ];
    }

    /**
     * @return array{0: AgendaDocument, 1: string}
     */
    public function storeSingle(Agenda $agenda, User $uploader, UploadedFile $file): array
    {
        $now = Carbon::now('Asia/Makassar')->locale('id');
        $uuid = (string) Str::uuid();
        $year = $now->format('Y');
        $month = $now->format('m');

        $extension = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?? 'bin'));
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $extension = 'bin';
        }

        $directory = "agenda-documents/{$year}/{$month}";
        $filename = "{$uuid}.{$extension}";
        $storedPath = Storage::disk(self::STORAGE_DISK)->putFileAs($directory, $file, $filename);

        if ($storedPath === false) {
            throw new \RuntimeException('Gagal menyimpan file dokumen ke penyimpanan.');
        }

        try {
            $document = $agenda->documents()->create([
                'uploaded_by' => $uploader->id,
                'path' => $storedPath,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'extension' => $extension,
                'mime_type' => Str::limit((string) ($file->getMimeType() ?: 'application/octet-stream'), 120, ''),
                'size_bytes' => (int) ($file->getSize() ?: 0),
                'uploaded_at' => $now,
            ]);
        } catch (Throwable $e) {
            $this->cleanupFiles([$storedPath]);
            throw $e;
        }

        return [$document, $storedPath];
    }

    public function deleteDocument(AgendaDocument $document): void
    {
        $path = $document->path;
        $document->delete();
        $this->cleanupFiles(array_filter([$path]));
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function cleanupFiles(array $paths): void
    {
        if (empty($paths)) {
            return;
        }

        Storage::disk(self::STORAGE_DISK)->delete($paths);
    }
}
