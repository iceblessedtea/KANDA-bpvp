<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Services\AgendaDocumentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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

    public function rules(): array
    {
        $isRapat = $this->resolvedFormType === 'rapat';
        $isTamu = $this->resolvedFormType === 'tamu';
        $isLainnya = $this->resolvedFormType === 'lainnya';
        $hasVacancy = $isTamu && (bool) $this->input('guest.has_job_vacancy', false);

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

            // Lowongan Kerja (jika has_job_vacancy = true)
            'vacancies' => [Rule::requiredIf($hasVacancy), 'nullable', 'array', $hasVacancy ? 'min:1' : 'min:0', 'max:20'],
            'vacancies.*.position' => [Rule::requiredIf($hasVacancy), 'nullable', 'string', 'max:150'],
            'vacancies.*.quota' => [Rule::requiredIf($hasVacancy), 'nullable', 'integer', 'min:1', 'max:9999'],
            'vacancies.*.qualifications' => [Rule::requiredIf($hasVacancy), 'nullable', 'string', 'max:5000'],
            'vacancies.*.work_location' => ['nullable', 'string', 'max:150'],
            'vacancies.*.deadline' => ['nullable', 'date'],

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

    public function messages(): array
    {
        return [
            'ended_at.after_or_equal' => 'Waktu selesai harus sama atau setelah waktu mulai.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau sudah dinonaktifkan.',
            'vacancies.required' => 'Tambahkan minimal 1 posisi lowongan jika informasi lowongan diaktifkan.',
            'vacancies.min' => 'Tambahkan minimal 1 posisi lowongan jika informasi lowongan diaktifkan.',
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
