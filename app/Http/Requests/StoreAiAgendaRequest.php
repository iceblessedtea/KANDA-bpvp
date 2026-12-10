<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAiAgendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxChars = (int) config('ai.limits.max_input_chars', 20000);
        $maxImages = (int) config('ai.limits.max_images', 3);
        $maxImageKb = (int) config('ai.limits.max_image_kb', 10240);
        $maxAudioKb = (int) config('ai.limits.max_audio_kb', 25600);

        return [
            'input_text' => ['nullable', 'string', 'max:'.$maxChars],
            'images' => ['nullable', 'array', 'max:'.$maxImages],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxImageKb],
            'audio' => ['nullable', 'file', 'mimes:mp3,m4a,wav,ogg,webm,mpga,mpeg,flac', 'max:'.$maxAudioKb],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasText = trim((string) $this->input('input_text', '')) !== '';
                $hasImages = is_array($this->file('images')) && count($this->file('images')) > 0;
                $hasAudio = $this->hasFile('audio');

                if (! $hasText && ! $hasImages && ! $hasAudio) {
                    $validator->errors()->add(
                        'input_text',
                        'Masukkan minimal satu bahan: teks catatan, gambar/brosur, atau rekaman suara.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.max' => 'Maksimal :max gambar dalam satu kali proses AI.',
            'images.*.image' => 'Setiap file gambar harus berupa gambar yang valid.',
            'images.*.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran setiap gambar maksimal 10 MB.',
            'audio.mimes' => 'Format audio harus MP3, M4A, WAV, OGG, WEBM, atau FLAC.',
            'audio.max' => 'Ukuran file audio maksimal 25 MB.',
        ];
    }
}
