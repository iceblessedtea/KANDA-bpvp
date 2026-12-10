<?php

return [
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
        'text_model' => env('GROQ_TEXT_MODEL', 'openai/gpt-oss-120b'),
        'stt_model' => env('GROQ_STT_MODEL', 'whisper-large-v3-turbo'),
        'vision_model' => env('GROQ_VISION_MODEL', 'meta-llama/llama-4-scout-17b-16e-instruct'),
        'timeout' => 120,
    ],

    'limits' => [
        // Unggahan
        'max_images' => 3,
        'max_image_kb' => 10240,
        'max_audio_kb' => 25600,
        'max_input_chars' => 20000,

        // Teks yang dikirim ke model ekstraksi (free tier ~8000 token/menit)
        'max_material_chars' => 10000,

        // Gambar dikecilkan sebelum dikirim (batas base64 Groq 4 MB)
        'image_max_side' => 1600,

        // Per pegawai
        'requests_per_hour' => 10,
    ],
];
