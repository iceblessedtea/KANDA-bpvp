<?php

namespace App\Http\Requests;

use App\Models\Agenda;
use App\Services\PhotoWatermarkService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAgendaPhotosRequest extends FormRequest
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
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'photos.required' => 'Pilih minimal satu foto untuk diunggah.',
            'photos.max' => 'Maksimal 10 foto dalam satu kali unggah.',
            'photos.*.image' => 'Setiap file yang diunggah harus berupa gambar.',
            'photos.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Agenda $agenda */
                $agenda = $this->route('agenda');
                $files = $this->file('photos', []);
                $newCount = is_array($files) ? count($files) : 0;
                $existingCount = $agenda->photos()->count();

                if (($existingCount + $newCount) > PhotoWatermarkService::MAX_PHOTOS_PER_AGENDA) {
                    $remaining = max(0, PhotoWatermarkService::MAX_PHOTOS_PER_AGENDA - $existingCount);
                    $validator->errors()->add(
                        'photos',
                        "Batas total 20 foto per agenda terlampaui. Sisa kuota foto: {$remaining}."
                    );
                }
            },
        ];
    }
}
