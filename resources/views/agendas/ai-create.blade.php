@extends('layouts.app')

@section('title', 'Buat Agenda dengan AI')

@section('content')
    <div class="space-y-5">
        <div>
            <a
                href="{{ route('agendas.create') }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-600 hover:text-navy-800 dark:text-slate-300 dark:hover:text-[#8BBCE8]"
            >
                <x-icon name="chevron-left" class="w-4 h-4" />
                <span>Kembali ke Form Manual</span>
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">
                Buat Agenda dengan AI
            </h1>
            <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                Tempel catatan rapat atau pesan WhatsApp, unggah foto brosur/surat, atau lampirkan rekaman suara. AI akan menentukan kategori dan menyimpannya sebagai Draf AI untuk Anda periksa.
            </p>
        </div>

        @if (! $isConfigured)
            <div class="rounded-[8px] border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200">
                <p class="font-semibold">Fitur AI belum aktif</p>
                <p class="mt-1">Tambahkan <code>GROQ_API_KEY</code> pada file <code>.env</code> server untuk mengaktifkan fitur ini.</p>
            </div>
        @endif

        @if ($errors->has('general'))
            <div class="rounded-[8px] border border-rose-300 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200">
                {{ $errors->first('general') }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('agendas.ai.store') }}"
            enctype="multipart/form-data"
            class="kanda-card kanda-card-ruled p-5 sm:p-6 space-y-5"
            x-data="{ submitting: false }"
            @submit="submitting = true"
        >
            @csrf

            <div>
                <label for="input_text" class="block text-sm font-semibold text-ink-900 dark:text-slate-100">
                    Catatan Teks / Pesan WhatsApp <span class="font-normal text-ink-500 dark:text-slate-400">(opsional)</span>
                </label>
                <p class="mt-0.5 text-xs text-ink-500 dark:text-slate-400">
                    Contoh: notulensi kasar rapat, pesan info lowongan dari HRD perusahaan, atau ringkasan kegiatan.
                </p>
                <textarea
                    id="input_text"
                    name="input_text"
                    rows="6"
                    placeholder="Tempel catatan rapat, pesan WhatsApp, atau detail kegiatan di sini..."
                    class="mt-2 block w-full rounded-[6px] border border-paper-border bg-white px-3.5 py-2.5 text-sm text-ink-900 focus:border-navy-700 focus:outline-none dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-100"
                >{{ old('input_text') }}</textarea>
                @error('input_text')
                    <p class="mt-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="images" class="block text-sm font-semibold text-ink-900 dark:text-slate-100">
                        Foto / Brosur / Screenshot <span class="font-normal text-ink-500 dark:text-slate-400">(maks. {{ $maxImages }} gambar)</span>
                    </label>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-slate-400">
                        JPG, PNG, atau WEBP (maks. 10 MB/file). Cocok untuk poster lowongan, surat undangan, atau catatan papan tulis.
                    </p>
                    <input
                        id="images"
                        name="images[]"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="mt-2 block w-full text-sm text-ink-700 file:mr-3 file:min-h-[40px] file:rounded-[6px] file:border file:border-paper-border file:bg-paper-subtle file:px-3.5 file:text-xs file:font-semibold file:text-ink-800 hover:file:bg-slate-200 dark:text-slate-300 dark:file:border-[#334559] dark:file:bg-[#1E2C3C] dark:file:text-slate-100"
                    >
                    @error('images')
                        <p class="mt-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                    @error('images.*')
                        <p class="mt-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="audio" class="block text-sm font-semibold text-ink-900 dark:text-slate-100">
                        Rekaman Suara / Voice Note <span class="font-normal text-ink-500 dark:text-slate-400">(maks. {{ $maxAudioMb }} MB)</span>
                    </label>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-slate-400">
                        MP3, M4A, WAV, OGG, WEBM, atau FLAC. Rekaman akan ditranskrip otomatis ke bahasa Indonesia.
                    </p>
                    <input
                        id="audio"
                        name="audio"
                        type="file"
                        accept="audio/*"
                        class="mt-2 block w-full text-sm text-ink-700 file:mr-3 file:min-h-[40px] file:rounded-[6px] file:border file:border-paper-border file:bg-paper-subtle file:px-3.5 file:text-xs file:font-semibold file:text-ink-800 hover:file:bg-slate-200 dark:text-slate-300 dark:file:border-[#334559] dark:file:bg-[#1E2C3C] dark:file:text-slate-100"
                    >
                    @error('audio')
                        <p class="mt-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="rounded-[6px] bg-paper-subtle p-3.5 text-xs text-ink-600 dark:bg-[#16212E] dark:text-slate-300">
                File yang diunggah hanya dipakai sementara untuk ekstraksi lalu dihapus otomatis setelah selesai. Kolom wajib yang tidak disebut di bahan akan diberi nilai awal aman (waktu sekarang, lokasi "Belum diisi") dan ditandai sebagai <strong>Draf AI</strong>.
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-paper-border dark:border-[#273647]">
                <a
                    href="{{ route('agendas.create') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-white text-sm font-semibold text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#16212E] dark:text-slate-200"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    :disabled="submitting || {{ $isConfigured ? 'false' : 'true' }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[6px] bg-navy-800 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-50 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E]"
                >
                    <x-icon name="sparkles" class="w-4 h-4" />
                    <span x-text="submitting ? 'Mengirim...' : 'Proses dengan AI'">Proses dengan AI</span>
                </button>
            </div>
        </form>
    </div>
@endsection
