<?php

namespace App\Http\Requests;

use App\Models\Agenda;
use App\Services\VacancyFlyerService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAgendaVacancyFlyersRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Agenda|null $agenda */
        $agenda = $this->route('agenda');

        return $agenda !== null && (bool) $this->user()?->can('update', $agenda);
    }

    public function rules(): array
    {
        return [
            'vacancy_flyers' => ['required', 'array', 'min:1', 'max:'.VacancyFlyerService::MAX_FLYERS_PER_BATCH],
            'vacancy_flyers.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'vacancy_flyers.required' => 'Pilih minimal satu foto flyer lowongan.',
            'vacancy_flyers.max' => 'Maksimal 5 foto flyer dalam satu kali unggah.',
            'vacancy_flyers.*.image' => 'Setiap flyer yang diunggah harus berupa gambar.',
            'vacancy_flyers.*.mimes' => 'Format foto flyer harus JPG, JPEG, PNG, atau WEBP.',
            'vacancy_flyers.*.max' => 'Ukuran setiap foto flyer maksimal 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Agenda $agenda */
                $agenda = $this->route('agenda');
                $files = $this->file('vacancy_flyers', []);
                $newCount = is_array($files) ? count($files) : 0;
                $existingCount = $agenda->vacancyFlyers()->count();

                if (($existingCount + $newCount) > VacancyFlyerService::MAX_FLYERS_PER_AGENDA) {
                    $remaining = max(0, VacancyFlyerService::MAX_FLYERS_PER_AGENDA - $existingCount);
                    $validator->errors()->add(
                        'vacancy_flyers',
                        "Batas total 10 foto flyer per agenda terlampaui. Sisa kuota flyer: {$remaining}."
                    );
                }
            },
        ];
    }
}
