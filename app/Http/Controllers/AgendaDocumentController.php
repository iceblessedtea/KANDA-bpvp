<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgendaDocumentsRequest;
use App\Models\Agenda;
use App\Models\AgendaDocument;
use App\Services\AgendaDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AgendaDocumentController extends Controller
{
    public function __construct(private AgendaDocumentService $documentService) {}

    public function store(StoreAgendaDocumentsRequest $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('update', $agenda);

        $writtenPaths = [];

        try {
            $count = DB::transaction(function () use ($request, $agenda, &$writtenPaths): int {
                $files = $request->file('documents', []);
                $result = $this->documentService->storeMany($agenda, $request->user(), $files);
                $writtenPaths = array_merge($writtenPaths, $result['writtenPaths']);

                return count($result['documents']);
            });
        } catch (Throwable $e) {
            $this->documentService->cleanupFiles($writtenPaths);
            report($e);

            return back()->withErrors([
                'documents' => 'Gagal menyimpan dokumen lampiran. Pastikan format file valid dan coba lagi.',
            ]);
        }

        return back()->with('status', "{$count} dokumen lampiran berhasil ditambahkan.");
    }

    public function download(Request $request, AgendaDocument $document): Response
    {
        $agenda = $document->agenda;
        Gate::authorize('view', $agenda);

        $disk = Storage::disk(AgendaDocumentService::STORAGE_DISK);
        if (! $disk->exists($document->path)) {
            abort(404, 'File dokumen tidak ditemukan di server.');
        }

        $safeName = str_replace(['"', '\\', '/', "\r", "\n"], '_', $document->original_name);

        if ($request->boolean('preview') && $document->isPdf()) {
            return response()->file($disk->path($document->path), [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$safeName.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->download($document->path, $safeName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(AgendaDocument $document): RedirectResponse
    {
        $agenda = $document->agenda;
        Gate::authorize('update', $agenda);

        $this->documentService->deleteDocument($document);

        return back()->with('status', 'Dokumen lampiran berhasil dihapus.');
    }
}
