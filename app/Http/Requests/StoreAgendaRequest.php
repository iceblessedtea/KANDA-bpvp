<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Services\AgendaDocumentService;
use App\Services\VacancyFlyerService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAgendaRequest extends FormRequest
{
    protected ?string $resolvedFormType = null;

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $categoryId = $this->input('category_id');
        if ($categoryId) {
            $this->resolvedFormType = Category::query()->whereKey($categoryId)->value('form_type');
        }

        if ($this->resolvedFormType === 'tamu') {
            $guest = $this->input('guest', []);
            $guest['has_job_vacancy'] = filter_var($guest['has_job_vacancy'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $this->merge(['guest' => $guest]);
        }
    }

    public function resolvedFormType(): ?string
    {
        return $this->resolvedFormType;
    }

    protected function existingVacancyFlyerCount(): int
    {
        return 0;
    }

    public function rules(): array
    {
        $isRapat = $this->resolvedFormType === 'rapat';
        $isTamu = $this->resolvedFormType === 'tamu';
        $isLainnya = $this->resolvedFormType === 'lainnya';
        $hasVacancy = $isTamu && (bool) $this->input('guest.has_job_vacancy', false);
        $hasManualRows = $hasVacancy && is_array($this->input('vacancies')) && count($this->input('vacancies')) > 0;

        return [
            'started_at' => ['required', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'title' => ['required', 'string', 'max:200'],
            'location' => ['required', 'string', 'max:200'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],

            // Rapat
            'meeting.chairperson' => [Rule::requiredIf($isRapat), 'nullable', 'string', 'max:150'],
            'meeting.participants' => [Rule::requiredIf($isRapat), 'nullable', 'string', 'max:5000'],
            'meeting.discussion' => [Rule::requiredIf($isRapat), 'nullable', 'string', 'max:20000'],
            'meeting.decisions' => ['nullable', 'string', 'max:10000'],
            'meeting.follow_ups' => ['nullable', 'string', 'max:10000'],

            // Tamu Perusahaan
            'guest.company_name' => [Rule::requiredIf($isTamu), 'nullable', 'string', 'max:200'],
            'guest.representative_name' => [Rule::requiredIf($isTamu), 'nullable', 'string', 'max:150'],
            'guest.representative_contact' => [Rule::requiredIf($isTamu), 'nullable', 'string', 'max:100'],
            'guest.representative_position' => ['nullable', 'string', 'max:100'],
            'guest.purpose' => [Rule::requiredIf($isTamu), 'nullable', 'string', 'max:5000'],
            'guest.has_job_vacancy' => ['nullable', 'boolean'],

            // Lowongan Kerja (bisa via foto flyer, input manual, atau keduanya)
            'vacancies' => ['nullable', 'array', 'max:20'],
            'vacancies.*.position' => [Rule::requiredIf($hasManualRows), 'nullable', 'string', 'max:150'],
            'vacancies.*.quota' => [Rule::requiredIf($hasManualRows), 'nullable', 'integer', 'min:1', 'max:9999'],
            'vacancies.*.qualifications' => [Rule::requiredIf($hasManualRows), 'nullable', 'string', 'max:5000'],
            'vacancies.*.work_location' => ['nullable', 'string', 'max:150'],
            'vacancies.*.deadline' => ['nullable', 'date'],

            // Foto Flyer Lowongan
            'vacancy_flyers' => ['nullable', 'array', 'max:'.VacancyFlyerService::MAX_FLYERS_PER_BATCH],
            'vacancy_flyers.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],

            // Kegiatan Lainnya
            'other.description' => [Rule::requiredIf($isLainnya), 'nullable', 'string', 'max:20000'],
            'other.result' => ['nullable', 'string', 'max:10000'],

            // Foto dokumentasi
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],

            // Lampiran dokumen
            'documents' => ['nullable', 'array', 'max:'.AgendaDocumentService::MAX_DOCUMENTS_PER_BATCH],
            'documents.*' => ['file', 'mimes:'.implode(',', AgendaDocumentService::ALLOWED_EXTENSIONS), 'max:10240'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $isTamu = $this->resolvedFormType === 'tamu';
                $hasVacancy = $isTamu && (bool) $this->input('guest.has_job_vacancy', false);

                if (! $hasVacancy) {
                    return;
                }

                $manualVacancies = $this->input('vacancies', []);
                $manualCount = is_array($manualVacancies) ? count($manualVacancies) : 0;

                $uploadedFlyers = $this->file('vacancy_flyers', []);
                $newFlyerCount = is_array($uploadedFlyers) ? count($uploadedFlyers) : 0;
                $totalFlyerCount = $this->existingVacancyFlyerCount() + $newFlyerCount;

                if ($manualCount === 0 && $totalFlyerCount === 0) {
                    $validator->errors()->add(
                        'vacancies',
                        'Unggah minimal 1 foto flyer lowongan atau tambahkan minimal 1 posisi secara manual.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'ended_at.after_or_equal' => 'Waktu selesai harus sama atau setelah waktu mulai.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau sudah dinonaktifkan.',
            'vacancy_flyers.max' => 'Maksimal 5 foto flyer dalam satu kali pengiriman.',
            'vacancy_flyers.*.image' => 'Setiap flyer lowongan harus berupa gambar.',
            'vacancy_flyers.*.mimes' => 'Format foto flyer harus JPG, JPEG, PNG, atau WEBP.',
            'vacancy_flyers.*.max' => 'Ukuran setiap foto flyer maksimal 10 MB.',
            'photos.max' => 'Maksimal 10 foto dalam satu kali pengiriman.',
            'photos.*.image' => 'Setiap file yang diunggah harus berupa gambar.',
            'photos.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 10 MB.',
            'documents.max' => 'Maksimal 5 dokumen dalam satu kali pengiriman.',
            'documents.*.file' => 'Setiap lampiran harus berupa file dokumen yang valid.',
            'documents.*.mimes' => 'Format dokumen harus PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, CSV, atau TXT.',
            'documents.*.max' => 'Ukuran setiap dokumen maksimal 10 MB.',
        ];
    }
}
