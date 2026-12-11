<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgendaVacancyFlyersRequest;
use App\Models\Agenda;
use App\Models\AgendaVacancyFlyer;
use App\Services\VacancyFlyerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

class AgendaVacancyFlyerController extends Controller
{
    public function __construct(private VacancyFlyerService $flyerService) {}

    public function store(StoreAgendaVacancyFlyersRequest $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('update', $agenda);

        $writtenPaths = [];

        try {
            $count = DB::transaction(function () use ($request, $agenda, &$writtenPaths): int {
                $files = $request->file('vacancy_flyers', []);
                $result = $this->flyerService->storeMany($agenda, $request->user(), $files);
                $writtenPaths = array_merge($writtenPaths, $result['writtenPaths']);

                if ($agenda->guestVisit && ! $agenda->guestVisit->has_job_vacancy) {
                    $agenda->guestVisit->update(['has_job_vacancy' => true]);
                }

                return count($result['flyers']);
            });
        } catch (Throwable $e) {
            $this->flyerService->cleanupFiles($writtenPaths);
            report($e);

            return back()->withErrors([
                'vacancy_flyers' => 'Gagal memproses foto flyer lowongan. Pastikan format gambar valid dan coba lagi.',
            ]);
        }

        return back()->with('status', "{$count} foto flyer lowongan berhasil ditambahkan.");
    }

    public function destroy(AgendaVacancyFlyer $flyer): RedirectResponse
    {
        $agenda = $flyer->agenda;
        Gate::authorize('update', $agenda);

        $this->flyerService->deleteFlyer($flyer);

        return back()->with('status', 'Foto flyer lowongan berhasil dihapus.');
    }
}
