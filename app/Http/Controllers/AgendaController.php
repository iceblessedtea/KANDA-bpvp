<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgendaRequest;
use App\Http\Requests\UpdateAgendaRequest;
use App\Models\Agenda;
use App\Models\Category;
use App\Services\AgendaDocumentService;
use App\Services\PhotoWatermarkService;
use App\Services\VacancyFlyerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class AgendaController extends Controller
{
    public function __construct(
        private PhotoWatermarkService $photoService,
        private AgendaDocumentService $documentService,
        private VacancyFlyerService $flyerService,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', Agenda::class);

        return redirect()->route('dashboard', $request->query());
    }

    public function create(): View
    {
        Gate::authorize('create', Agenda::class);

        $categories = Category::query()->active()->ordered()->get();
        $defaultStartedAt = Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i');

        return view('agendas.create', [
            'categories' => $categories,
            'defaultStartedAt' => $defaultStartedAt,
        ]);
    }

    public function store(StoreAgendaRequest $request): RedirectResponse
    {
        Gate::authorize('create', Agenda::class);

        $validated = $request->validated();
        $formType = $request->resolvedFormType();
        $writtenPhotoPaths = [];
        $writtenDocPaths = [];
        $writtenFlyerPaths = [];

        try {
            $agenda = DB::transaction(function () use ($request, $validated, $formType, &$writtenPhotoPaths, &$writtenDocPaths, &$writtenFlyerPaths): Agenda {
                $agenda = Agenda::create([
                    'user_id' => $request->user()->id,
                    'category_id' => $validated['category_id'],
                    'title' => $validated['title'],
                    'location' => $validated['location'],
                    'started_at' => Carbon::parse($validated['started_at'], 'Asia/Makassar'),
                    'ended_at' => ! empty($validated['ended_at'])
                        ? Carbon::parse($validated['ended_at'], 'Asia/Makassar')
                        : null,
                ]);

                $this->syncCategoryDetails($agenda, (string) $formType, $validated);

                $hasVacancy = $formType === 'tamu' && (bool) ($validated['guest']['has_job_vacancy'] ?? false);
                $flyers = $request->file('vacancy_flyers', []);
                if ($hasVacancy && is_array($flyers) && count($flyers) > 0) {
                    $flyerResult = $this->flyerService->storeMany($agenda, $request->user(), $flyers);
                    $writtenFlyerPaths = array_merge($writtenFlyerPaths, $flyerResult['writtenPaths']);
                }

                $photos = $request->file('photos', []);
                if (is_array($photos) && count($photos) > 0) {
                    $result = $this->photoService->storeMany($agenda, $request->user(), $photos);
                    $writtenPhotoPaths = array_merge($writtenPhotoPaths, $result['writtenPaths']);
                }

                $documents = $request->file('documents', []);
                if (is_array($documents) && count($documents) > 0) {
                    $docResult = $this->documentService->storeMany($agenda, $request->user(), $documents);
                    $writtenDocPaths = array_merge($writtenDocPaths, $docResult['writtenPaths']);
                }

                return $agenda;
            });
        } catch (Throwable $e) {
            $this->photoService->cleanupFiles($writtenPhotoPaths);
            $this->documentService->cleanupFiles($writtenDocPaths);
            $this->flyerService->cleanupFiles($writtenFlyerPaths);
            report($e);

            return back()
                ->withInput()
                ->withErrors(['general' => 'Gagal menyimpan agenda atau memproses lampiran. Silakan periksa file dan coba lagi.']);
        }

        return redirect()
            ->route('agendas.show', $agenda)
            ->with('status', 'Agenda berhasil disimpan.');
    }

    public function show(Agenda $agenda): View
    {
        Gate::authorize('view', $agenda);

        $agenda->load([
            'user:id,name,nip,position',
            'updatedByUser:id,name',
            'category:id,name,color,form_type,is_active',
            'meeting',
            'guestVisit',
            'otherActivity',
            'jobVacancies',
            'vacancyFlyers.uploader:id,name',
            'photos.uploader:id,name',
            'documents.uploader:id,name',
        ]);

        return view('agendas.show', [
            'agenda' => $agenda,
            'remainingPhotoSlots' => max(0, PhotoWatermarkService::MAX_PHOTOS_PER_AGENDA - $agenda->photos->count()),
            'remainingDocumentSlots' => max(0, AgendaDocumentService::MAX_DOCUMENTS_PER_AGENDA - $agenda->documents->count()),
            'remainingFlyerSlots' => max(0, VacancyFlyerService::MAX_FLYERS_PER_AGENDA - $agenda->vacancyFlyers->count()),
        ]);
    }

    public function edit(Agenda $agenda): View
    {
        Gate::authorize('update', $agenda);

        $agenda->load([
            'category',
            'meeting',
            'guestVisit',
            'otherActivity',
            'jobVacancies',
            'vacancyFlyers.uploader:id,name',
            'photos.uploader:id,name',
            'documents.uploader:id,name',
        ]);

        $categories = Category::query()
            ->ordered()
            ->where(function ($q) use ($agenda): void {
                $q->where('is_active', true)
                    ->orWhere('id', $agenda->category_id);
            })
            ->get();

        return view('agendas.edit', [
            'agenda' => $agenda,
            'categories' => $categories,
            'remainingPhotoSlots' => max(0, PhotoWatermarkService::MAX_PHOTOS_PER_AGENDA - $agenda->photos->count()),
            'remainingDocumentSlots' => max(0, AgendaDocumentService::MAX_DOCUMENTS_PER_AGENDA - $agenda->documents->count()),
            'remainingFlyerSlots' => max(0, VacancyFlyerService::MAX_FLYERS_PER_AGENDA - $agenda->vacancyFlyers->count()),
        ]);
    }

    public function update(UpdateAgendaRequest $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('update', $agenda);

        $validated = $request->validated();
        $newFormType = (string) $request->resolvedFormType();
        $oldCategoryId = (int) $agenda->category_id;
        $oldFormType = (string) $agenda->category?->form_type;
        $writtenPhotoPaths = [];
        $writtenDocPaths = [];
        $writtenFlyerPaths = [];

        try {
            DB::transaction(function () use ($request, $agenda, $validated, $oldCategoryId, $oldFormType, $newFormType, &$writtenPhotoPaths, &$writtenDocPaths, &$writtenFlyerPaths): void {
                $agenda->update([
                    'category_id' => $validated['category_id'],
                    'title' => $validated['title'],
                    'location' => $validated['location'],
                    'started_at' => Carbon::parse($validated['started_at'], 'Asia/Makassar'),
                    'ended_at' => ! empty($validated['ended_at'])
                        ? Carbon::parse($validated['ended_at'], 'Asia/Makassar')
                        : null,
                    'updated_by' => $request->user()->id,
                ]);

                if ((int) $validated['category_id'] !== $oldCategoryId || $oldFormType !== $newFormType) {
                    $this->clearAllCategoryDetails($agenda);
                }

                $this->syncCategoryDetails($agenda, $newFormType, $validated);

                $hasVacancy = $newFormType === 'tamu' && (bool) ($validated['guest']['has_job_vacancy'] ?? false);
                $flyers = $request->file('vacancy_flyers', []);
                if ($hasVacancy && is_array($flyers) && count($flyers) > 0) {
                    $flyerResult = $this->flyerService->storeMany($agenda, $request->user(), $flyers);
                    $writtenFlyerPaths = array_merge($writtenFlyerPaths, $flyerResult['writtenPaths']);
                }

                $photos = $request->file('photos', []);
                if (is_array($photos) && count($photos) > 0) {
                    $result = $this->photoService->storeMany($agenda, $request->user(), $photos);
                    $writtenPhotoPaths = array_merge($writtenPhotoPaths, $result['writtenPaths']);
                }

                $documents = $request->file('documents', []);
                if (is_array($documents) && count($documents) > 0) {
                    $docResult = $this->documentService->storeMany($agenda, $request->user(), $documents);
                    $writtenDocPaths = array_merge($writtenDocPaths, $docResult['writtenPaths']);
                }
            });
        } catch (Throwable $e) {
            $this->photoService->cleanupFiles($writtenPhotoPaths);
            $this->documentService->cleanupFiles($writtenDocPaths);
            $this->flyerService->cleanupFiles($writtenFlyerPaths);
            report($e);

            return back()
                ->withInput()
                ->withErrors(['general' => 'Gagal memperbarui agenda atau memproses lampiran baru. Silakan coba lagi.']);
        }

        return redirect()
            ->route('agendas.show', $agenda)
            ->with('status', 'Perubahan agenda berhasil disimpan.');
    }

    public function destroy(Agenda $agenda): RedirectResponse
    {
        Gate::authorize('delete', $agenda);

        $dateParam = $agenda->started_at?->setTimezone('Asia/Makassar')->toDateString();
        $agenda->delete();

        return redirect()
            ->route('dashboard', $dateParam ? ['date' => $dateParam] : [])
            ->with('status', 'Agenda berhasil dihapus.');
    }

    private function clearAllCategoryDetails(Agenda $agenda): void
    {
        $agenda->meeting()->delete();
        $agenda->guestVisit()->delete();
        $agenda->otherActivity()->delete();
        $agenda->jobVacancies()->delete();
        $this->flyerService->deleteAllForAgenda($agenda);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncCategoryDetails(Agenda $agenda, string $formType, array $validated): void
    {
        if ($formType === 'rapat') {
            $meeting = $validated['meeting'] ?? [];
            $agenda->meeting()->updateOrCreate(
                ['agenda_id' => $agenda->id],
                [
                    'chairperson' => $meeting['chairperson'],
                    'participants' => $meeting['participants'],
                    'discussion' => $meeting['discussion'],
                    'decisions' => $meeting['decisions'] ?? null,
                    'follow_ups' => $meeting['follow_ups'] ?? null,
                ]
            );
            $agenda->guestVisit()->delete();
            $agenda->otherActivity()->delete();
            $agenda->jobVacancies()->delete();

            return;
        }

        if ($formType === 'tamu') {
            $guest = $validated['guest'] ?? [];
            $hasVacancy = (bool) ($guest['has_job_vacancy'] ?? false);

            $agenda->guestVisit()->updateOrCreate(
                ['agenda_id' => $agenda->id],
                [
                    'company_name' => $guest['company_name'],
                    'representative_name' => $guest['representative_name'],
                    'representative_contact' => $guest['representative_contact'],
                    'representative_position' => $guest['representative_position'] ?? null,
                    'purpose' => $guest['purpose'],
                    'has_job_vacancy' => $hasVacancy,
                ]
            );

            $agenda->meeting()->delete();
            $agenda->otherActivity()->delete();
            $agenda->jobVacancies()->delete();

            if (! $hasVacancy) {
                $this->flyerService->deleteAllForAgenda($agenda);
            }

            if ($hasVacancy && ! empty($validated['vacancies'])) {
                foreach ($validated['vacancies'] as $vacancy) {
                    $agenda->jobVacancies()->create([
                        'position' => $vacancy['position'],
                        'quota' => (int) $vacancy['quota'],
                        'qualifications' => $vacancy['qualifications'],
                        'work_location' => $vacancy['work_location'] ?? null,
                        'deadline' => ! empty($vacancy['deadline']) ? $vacancy['deadline'] : null,
                    ]);
                }
            }

            return;
        }

        if ($formType === 'lainnya') {
            $other = $validated['other'] ?? [];
            $agenda->otherActivity()->updateOrCreate(
                ['agenda_id' => $agenda->id],
                [
                    'description' => $other['description'],
                    'result' => $other['result'] ?? null,
                ]
            );
            $agenda->meeting()->delete();
            $agenda->guestVisit()->delete();
            $agenda->jobVacancies()->delete();
        }
    }
}
