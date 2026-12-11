<?php

return [
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
        'text_model' => env('GROQ_TEXT_MODEL', 'openai/gpt-oss-120b'),
        'stt_model' => env('GROQ_STT_MODEL', 'whisper-large-v3-turbo'),
        'vision_model' => env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b'),
        'timeout' => 120,
    ],

    // Jalankan sinkron secara default agar tetap berfungsi di VPS tanpa queue worker.
    // Set AI_USE_QUEUE=true di .env jika ingin memproses lewat antrean background.
    'use_queue' => (bool) env('AI_USE_QUEUE', false),

    'limits' => [
        // Unggahan
        'max_images' => 3,
        'max_image_kb' => 10240,
        'max_audio_kb' => 25600,
        'max_input_chars' => 20000,

        // Teks yang dikirim ke model ekstraksi (hemat kuota free tier 8000 TPM)
        'max_material_chars' => 6000,

        // Gambar dikecilkan sebelum dikirim (hemat token vision & cepat)
        'image_max_side' => 1024,

        // Per pegawai
        'requests_per_hour' => 10,
    ],
];
