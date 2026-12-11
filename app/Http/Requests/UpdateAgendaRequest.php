<?php

namespace App\Http\Requests;

use App\Models\Agenda;
use App\Models\Category;
use App\Services\AgendaDocumentService;
use App\Services\PhotoWatermarkService;
use App\Services\VacancyFlyerService;
use Illuminate\Validation\Validator;

class UpdateAgendaRequest extends StoreAgendaRequest
{
    public function authorize(): bool
    {
        /** @var Agenda|null $agenda */
        $agenda = $this->route('agenda');

        return $agenda !== null && (bool) $this->user()?->can('update', $agenda);
    }

    protected function existingVacancyFlyerCount(): int
    {
        /** @var Agenda|null $agenda */
        $agenda = $this->route('agenda');

        return $agenda ? $agenda->vacancyFlyers()->count() : 0;
    }

    public function rules(): array
    {
        $rules = parent::rules();

        /** @var Agenda $agenda */
        $agenda = $this->route('agenda');

        $rules['category_id'] = [
            'required',
            'exists:categories,id',
            function (string $attribute, mixed $value, \Closure $fail) use ($agenda): void {
                $category = Category::query()->find($value);
                if (! $category) {
                    $fail('Kategori tidak ditemukan.');

                    return;
                }

                if (! $category->is_active && (int) $category->id !== (int) $agenda->category_id) {
                    $fail('Kategori yang dinonaktifkan tidak dapat dipilih.');
                }
            },
        ];

        return $rules;
    }

    public function after(): array
    {
        return array_merge(parent::after(), [
            function (Validator $validator): void {
                /** @var Agenda $agenda */
                $agenda = $this->route('agenda');
                $newPhotos = $this->file('photos', []);
                $newCount = is_array($newPhotos) ? count($newPhotos) : 0;

                if ($newCount > 0) {
                    $existingCount = $agenda->photos()->count();
                    if (($existingCount + $newCount) > PhotoWatermarkService::MAX_PHOTOS_PER_AGENDA) {
                        $remaining = max(0, PhotoWatermarkService::MAX_PHOTOS_PER_AGENDA - $existingCount);
                        $validator->errors()->add(
                            'photos',
                            "Batas total 20 foto per agenda terlampaui. Sisa kuota foto untuk agenda ini: {$remaining}."
                        );
                    }
                }

                $newDocs = $this->file('documents', []);
                $newDocCount = is_array($newDocs) ? count($newDocs) : 0;

                if ($newDocCount > 0) {
                    $existingDocCount = $agenda->documents()->count();
                    if (($existingDocCount + $newDocCount) > AgendaDocumentService::MAX_DOCUMENTS_PER_AGENDA) {
                        $remainingDocs = max(0, AgendaDocumentService::MAX_DOCUMENTS_PER_AGENDA - $existingDocCount);
                        $validator->errors()->add(
                            'documents',
                            "Batas total 10 dokumen per agenda terlampaui. Sisa kuota dokumen untuk agenda ini: {$remainingDocs}."
                        );
                    }
                }

                $newFlyers = $this->file('vacancy_flyers', []);
                $newFlyerCount = is_array($newFlyers) ? count($newFlyers) : 0;

                if ($newFlyerCount > 0) {
                    $existingFlyerCount = $agenda->vacancyFlyers()->count();
                    if (($existingFlyerCount + $newFlyerCount) > VacancyFlyerService::MAX_FLYERS_PER_AGENDA) {
                        $remainingFlyers = max(0, VacancyFlyerService::MAX_FLYERS_PER_AGENDA - $existingFlyerCount);
                        $validator->errors()->add(
                            'vacancy_flyers',
                            "Batas total 10 foto flyer per agenda terlampaui. Sisa kuota flyer untuk agenda ini: {$remainingFlyers}."
                        );
                    }
                }
            },
        ]);
    }
}
