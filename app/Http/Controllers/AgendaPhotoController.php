<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgendaPhotosRequest;
use App\Models\Agenda;
use App\Models\AgendaPhoto;
use App\Services\PhotoWatermarkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

class AgendaPhotoController extends Controller
{
    public function __construct(private PhotoWatermarkService $photoService) {}

    public function store(StoreAgendaPhotosRequest $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('update', $agenda);

        $writtenPaths = [];

        try {
            $count = DB::transaction(function () use ($request, $agenda, &$writtenPaths): int {
                $files = $request->file('photos', []);
                $result = $this->photoService->storeMany($agenda, $request->user(), $files);
                $writtenPaths = array_merge($writtenPaths, $result['writtenPaths']);

                return count($result['photos']);
            });
        } catch (Throwable $e) {
            $this->photoService->cleanupFiles($writtenPaths);
            report($e);

            return back()->withErrors([
                'photos' => 'Gagal memproses foto yang diunggah. Pastikan format gambar valid dan coba lagi.',
            ]);
        }

        return back()->with('status', "{$count} foto dokumentasi berhasil ditambahkan dengan watermark.");
    }

    public function destroy(AgendaPhoto $photo): RedirectResponse
    {
        $agenda = $photo->agenda;
        Gate::authorize('update', $agenda);

        $this->photoService->deletePhoto($photo);

        return back()->with('status', 'Foto dokumentasi berhasil dihapus.');
    }
}
