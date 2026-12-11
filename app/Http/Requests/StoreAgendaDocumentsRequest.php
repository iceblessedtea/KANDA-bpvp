<?php

namespace App\Http\Requests;

use App\Models\Agenda;
use App\Services\AgendaDocumentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAgendaDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Agenda|null $agenda */
        $agenda = $this->route('agenda');

        return $agenda !== null && (bool) $this->user()?->can('update', $agenda);
    }

    public function rules(): array
    {
        $mimes = implode(',', AgendaDocumentService::ALLOWED_EXTENSIONS);

        return [
            'documents' => ['required', 'array', 'min:1', 'max:'.AgendaDocumentService::MAX_DOCUMENTS_PER_BATCH],
            'documents.*' => ['required', 'file', "mimes:{$mimes}", 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'documents.required' => 'Pilih minimal satu dokumen untuk dilampirkan.',
            'documents.max' => 'Maksimal 5 dokumen dalam satu kali unggah.',
            'documents.*.file' => 'Setiap lampiran harus berupa file dokumen yang valid.',
            'documents.*.mimes' => 'Format dokumen harus PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, CSV, atau TXT.',
            'documents.*.max' => 'Ukuran setiap dokumen maksimal 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Agenda $agenda */
                $agenda = $this->route('agenda');
                $files = $this->file('documents', []);
                $newCount = is_array($files) ? count($files) : 0;
                $existingCount = $agenda->documents()->count();

                if (($existingCount + $newCount) > AgendaDocumentService::MAX_DOCUMENTS_PER_AGENDA) {
                    $remaining = max(0, AgendaDocumentService::MAX_DOCUMENTS_PER_AGENDA - $existingCount);
                    $validator->errors()->add(
                        'documents',
                        "Batas total 10 dokumen per agenda terlampaui. Sisa kuota dokumen: {$remaining}."
                    );
                }
            },
        ];
    }
}
