<?php

namespace App\Http\Requests;

use App\Models\Agenda;
use App\Models\Category;
use App\Services\PhotoWatermarkService;
use Illuminate\Validation\Validator;

class UpdateAgendaRequest extends StoreAgendaRequest
{
    public function authorize(): bool
    {
        /** @var Agenda|null $agenda */
        $agenda = $this->route('agenda');

        return $agenda !== null && (bool) $this->user()?->can('update', $agenda);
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
        return [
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
            },
        ];
    }
}
