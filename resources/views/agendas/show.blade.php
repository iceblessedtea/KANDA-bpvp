@extends('layouts.app')

@section('title', $agenda->title)

@section('content')
    @php
        $lightboxItems = $agenda->photos->map(fn ($p) => [
            'url' => $p->url(),
            'thumb' => $p->thumbnailUrl(),
            'name' => $p->original_name ?? 'Foto Dokumentasi',
            'uploader' => $p->uploader?->name ?? '-',
            'uploaded_at' => $p->uploaded_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i:s').' WITA',
            'dimensions' => "{$p->width} x {$p->height} px",
            'size' => number_format($p->size_bytes / 1024, 0).' KB',
        ])->values()->all();

        $flyerLightboxItems = $agenda->vacancyFlyers->map(fn ($f) => [
            'url' => $f->url(),
            'thumb' => $f->thumbnailUrl(),
            'name' => $f->original_name ?? 'Flyer Lowongan Kerja',
            'uploader' => $f->uploader?->name ?? '-',
            'uploaded_at' => $f->uploaded_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i:s').' WITA',
            'dimensions' => "{$f->width} x {$f->height} px",
            'size' => number_format($f->size_bytes / 1024, 0).' KB',
        ])->values()->all();
    @endphp

    <div
        class="space-y-6"
        x-data="{
            deleteModalOpen: false,
            lastDeleteTrigger: null,
            openDeleteModal(el) {
                this.lastDeleteTrigger = el;
                this.deleteModalOpen = true;
                this.$nextTick(() => this.$refs.cancelDeleteBtn?.focus());
            },
            closeDeleteModal() {
                this.deleteModalOpen = false;
                this.$nextTick(() => this.lastDeleteTrigger?.focus());
            }
        }"
        @keydown.escape.window="if (deleteModalOpen) closeDeleteModal()"
    >
        {{-- Top Bar Navigation & Actions --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <a
                href="{{ route('dashboard', ['date' => $agenda->started_at?->timezone('Asia/Makassar')->toDateString()]) }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-600 hover:text-navy-800 dark:text-slate-300 dark:hover:text-[#8BBCE8]"
            >
                <x-icon name="chevron-left" class="w-4 h-4" />
                <span>Kembali ke Dashboard ({{ $agenda->started_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }})</span>
            </a>

            @if (auth()->user()->can('update', $agenda) || auth()->user()->can('delete', $agenda))
                <div class="flex items-center gap-2">
                    @can('update', $agenda)
                        <a
                            href="{{ route('agendas.edit', $agenda) }}"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-[6px] border border-navy-800 bg-white text-sm font-semibold text-navy-800 hover:bg-navy-100 dark:border-[#5B9BD5] dark:bg-[#16212E] dark:text-[#8BBCE8] dark:hover:bg-[#1E354D]"
                        >
                            <x-icon name="pencil" class="w-4 h-4" />
                            <span>Edit Agenda</span>
                        </a>
                    @endcan

                    @can('delete', $agenda)
                        <button
                            type="button"
                            @click="openDeleteModal($el)"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-[6px] border border-rose-300 bg-rose-50 text-sm font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200 dark:hover:bg-rose-950"
                        >
                            <x-icon name="trash" class="w-4 h-4" />
                            <span>Hapus</span>
                        </button>
                    @endcan
                </div>
            @endif
        </div>

        {{-- Header & General Info Card --}}
        @if ($agenda->is_ai_draft)
            <div class="rounded-[8px] border border-amber-300 bg-amber-50 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 dark:border-amber-800 dark:bg-amber-950/60">
                <div class="text-sm text-amber-950 dark:text-amber-100">
                    <p class="font-semibold flex items-center gap-1.5">
                        <x-icon name="sparkles" class="w-4 h-4 shrink-0" />
                        <span>Draf AI — Perlu Pemeriksaan</span>
                    </p>
                    <p class="mt-0.5 text-amber-900/90 dark:text-amber-200/90">
                        Agenda ini diisi otomatis oleh AI. Periksa tanggal, lokasi, dan detailnya, lalu klik Konfirmasi jika sudah sesuai.
                    </p>
                </div>
                @can('update', $agenda)
                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            href="{{ route('agendas.edit', $agenda) }}"
                            class="inline-flex items-center justify-center min-h-[40px] px-3.5 rounded-[6px] border border-amber-400 bg-white text-xs font-semibold text-amber-950 hover:bg-amber-100 dark:border-amber-700 dark:bg-[#16212E] dark:text-amber-100"
                        >
                            Edit Draf
                        </a>
                        <form method="POST" action="{{ route('agendas.ai.confirm', $agenda) }}">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3.5 rounded-[6px] bg-navy-800 text-xs font-semibold text-white hover:bg-navy-900"
                            >
                                <x-icon name="check" class="w-3.5 h-3.5" />
                                <span>Konfirmasi</span>
                            </button>
                        </form>
                    </div>
                @endcan
            </div>
        @endif

        <article class="kanda-card kanda-card-ruled p-5 sm:p-7 space-y-5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-3 py-0.5 rounded-full border text-xs font-semibold {{ $agenda->category?->badgeClasses() }}">
                    {{ $agenda->category?->name ?? 'Tanpa Kategori' }}
                </span>

                @if ($agenda->is_ai_draft)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-[5px] bg-amber-100 text-amber-900 border border-amber-300 text-xs font-semibold dark:bg-amber-950/70 dark:text-amber-200 dark:border-amber-800">
                        <x-icon name="sparkles" class="w-3.5 h-3.5" />
                        <span>Draf AI</span>
                    </span>
                @endif

                @if ($agenda->guestVisit?->has_job_vacancy)
                    @php
                        $vacancyBadgeParts = [];
                        if ($agenda->jobVacancies->count() > 0) {
                            $vacancyBadgeParts[] = $agenda->jobVacancies->count().' Posisi';
                        }
                        if ($agenda->vacancyFlyers->count() > 0) {
                            $vacancyBadgeParts[] = $agenda->vacancyFlyers->count().' Flyer';
                        }
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-[5px] bg-accent-100 text-accent-700 border border-amber-300/70 text-xs font-semibold dark:bg-amber-950/70 dark:text-amber-200 dark:border-amber-800/70">
                        <x-icon name="briefcase" class="w-3.5 h-3.5" />
                        <span>Info Lowongan Kerja{{ count($vacancyBadgeParts) ? ' ('.implode(' · ', $vacancyBadgeParts).')' : '' }}</span>
                    </span>
                @endif
            </div>

            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100 leading-snug">
                {{ $agenda->title }}
            </h1>

            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-paper-border dark:border-[#273647] text-sm">
                <div class="flex items-start gap-2.5">
                    <x-icon name="clock" class="w-4 h-4 shrink-0 text-navy-800 dark:text-[#8BBCE8] mt-0.5" />
                    <div>
                        <dt class="text-xs font-medium text-ink-500 dark:text-slate-400">Tanggal &amp; Waktu (WITA)</dt>
                        <dd class="mt-0.5 font-medium text-ink-900 dark:text-slate-100">
                            {{ $agenda->started_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('l, d F Y') }}
                        </dd>
                        <dd class="font-mono text-xs text-ink-700 dark:text-slate-300 mt-0.5">
                            {{ $agenda->started_at?->timezone('Asia/Makassar')->format('H:i') }}
                            @if ($agenda->ended_at)
                                s.d. {{ $agenda->ended_at->timezone('Asia/Makassar')->format('H:i') }}
                            @endif
                            WITA
                        </dd>
                    </div>
                </div>

                <div class="flex items-start gap-2.5">
                    <x-icon name="map-pin" class="w-4 h-4 shrink-0 text-navy-800 dark:text-[#8BBCE8] mt-0.5" />
                    <div>
                        <dt class="text-xs font-medium text-ink-500 dark:text-slate-400">Lokasi</dt>
                        <dd class="mt-0.5 font-medium text-ink-900 dark:text-slate-100">{{ $agenda->location }}</dd>
                    </div>
                </div>

                <div class="flex items-start gap-2.5">
                    <x-icon name="user" class="w-4 h-4 shrink-0 text-navy-800 dark:text-[#8BBCE8] mt-0.5" />
                    <div>
                        <dt class="text-xs font-medium text-ink-500 dark:text-slate-400">Dicatat Oleh</dt>
                        <dd class="mt-0.5 font-medium text-ink-900 dark:text-slate-100">{{ $agenda->user?->name }}</dd>
                        @if ($agenda->user?->position)
                            <dd class="text-xs text-ink-500 dark:text-slate-400">{{ $agenda->user->position }}</dd>
                        @endif
                    </div>
                </div>
            </dl>
        </article>

        {{-- Dynamic Category Detail Section --}}
        @if ($agenda->category?->form_type === 'rapat' && $agenda->meeting)
            <section class="kanda-card p-5 sm:p-6 space-y-5" aria-label="Notulensi Rapat">
                <h2 class="text-base font-bold text-ink-900 dark:text-slate-100 pb-3 border-b border-paper-border dark:border-[#273647]">
                    Notulensi Rapat
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-sm">
                    <div>
                        <h3 class="text-xs font-semibold text-ink-500 dark:text-slate-400 mb-1">Pimpinan Rapat</h3>
                        <p class="font-medium text-ink-900 dark:text-slate-100">{{ $agenda->meeting->chairperson }}</p>
                    </div>

                    <div>
                        <h3 class="text-xs font-semibold text-ink-500 dark:text-slate-400 mb-1">Peserta Hadir</h3>
                        <div class="whitespace-pre-line text-ink-800 dark:text-slate-200 leading-relaxed">{{ $agenda->meeting->participants }}</div>
                    </div>
                </div>

                <div class="pt-4 border-t border-paper-border dark:border-[#273647] space-y-4 text-sm">
                    <div>
                        <h3 class="text-xs font-semibold text-ink-500 dark:text-slate-400 mb-1.5">Pembahasan</h3>
                        <div class="whitespace-pre-line text-ink-900 dark:text-slate-100 leading-relaxed">{{ $agenda->meeting->discussion }}</div>
                    </div>

                    @if ($agenda->meeting->decisions)
                        <div>
                            <h3 class="text-xs font-semibold text-ink-500 dark:text-slate-400 mb-1.5">Keputusan Rapat</h3>
                            <div class="whitespace-pre-line text-ink-900 dark:text-slate-100 leading-relaxed">{{ $agenda->meeting->decisions }}</div>
                        </div>
                    @endif

                    @if ($agenda->meeting->follow_ups)
                        <div>
                            <h3 class="text-xs font-semibold text-ink-500 dark:text-slate-400 mb-1.5">Tindak Lanjut</h3>
                            <div class="whitespace-pre-line text-ink-900 dark:text-slate-100 leading-relaxed">{{ $agenda->meeting->follow_ups }}</div>
                        </div>
                    @endif
                </div>
            </section>
        @elseif ($agenda->category?->form_type === 'tamu' && $agenda->guestVisit)
            <section class="kanda-card p-5 sm:p-6 space-y-5" aria-label="Detail Kunjungan Tamu Perusahaan">
                <h2 class="text-base font-bold text-ink-900 dark:text-slate-100 pb-3 border-b border-paper-border dark:border-[#273647]">
                    Detail Kunjungan Tamu Perusahaan
                </h2>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs font-semibold text-ink-500 dark:text-slate-400">Nama Perusahaan / Mitra</dt>
                        <dd class="mt-1 font-semibold text-ink-900 dark:text-slate-100">{{ $agenda->guestVisit->company_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-ink-500 dark:text-slate-400">Perwakilan</dt>
                        <dd class="mt-1 font-medium text-ink-900 dark:text-slate-100">
                            {{ $agenda->guestVisit->representative_name }}
                            @if ($agenda->guestVisit->representative_position)
                                <span class="text-ink-500 dark:text-slate-400">({{ $agenda->guestVisit->representative_position }})</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold text-ink-500 dark:text-slate-400">Kontak Perwakilan</dt>
                        <dd class="mt-1 font-mono text-ink-900 dark:text-slate-100">{{ $agenda->guestVisit->representative_contact }}</dd>
                    </div>
                    <div class="sm:col-span-2 pt-3 border-t border-paper-border dark:border-[#273647]">
                        <dt class="text-xs font-semibold text-ink-500 dark:text-slate-400 mb-1.5">Keperluan Kunjungan</dt>
                        <dd class="whitespace-pre-line text-ink-900 dark:text-slate-100 leading-relaxed">{{ $agenda->guestVisit->purpose }}</dd>
                    </div>
                </dl>

                @if ($agenda->guestVisit->has_job_vacancy || $agenda->vacancyFlyers->isNotEmpty() || $agenda->jobVacancies->isNotEmpty())
                    <div class="pt-4 border-t border-paper-border dark:border-[#273647] space-y-5">
                        <div class="flex items-center gap-2">
                            <x-icon name="briefcase" class="w-5 h-5 text-accent-600 dark:text-[#E0863B]" />
                            <h3 class="text-sm font-bold text-ink-900 dark:text-slate-100">
                                Informasi Lowongan Kerja
                            </h3>
                        </div>

                        {{-- Foto Flyer Lowongan --}}
                        <div
                            class="space-y-3"
                            x-data="photoLightbox(@js($flyerLightboxItems))"
                            @keydown.escape.window="if (open) close()"
                            @keydown.arrow-left.window="if (open) prev()"
                            @keydown.arrow-right.window="if (open) next()"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-xs font-semibold text-ink-600 dark:text-slate-300">
                                    Foto Flyer Lowongan (<span class="font-mono">{{ $agenda->vacancyFlyers->count() }}</span>/10)
                                </h4>
                            </div>

                            @if ($agenda->vacancyFlyers->isNotEmpty())
                                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
                                    @foreach ($agenda->vacancyFlyers as $fIdx => $flyer)
                                        <figure class="rounded-[8px] border border-paper-border overflow-hidden bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] flex flex-col">
                                            <button
                                                type="button"
                                                @click="show({{ $fIdx }})"
                                                aria-label="Perbesar flyer lowongan {{ $fIdx + 1 }}"
                                                class="block w-full text-left focus-visible:outline-offset-[-2px]"
                                            >
                                                <img
                                                    src="{{ $flyer->thumbnailUrl() }}"
                                                    alt="Flyer lowongan {{ $agenda->guestVisit->company_name }}"
                                                    width="400"
                                                    height="300"
                                                    loading="lazy"
                                                    class="w-full aspect-4/3 object-cover hover:opacity-90 transition-opacity"
                                                >
                                            </button>
                                            <figcaption class="p-2.5 flex-1 flex flex-col justify-between gap-2 text-xs">
                                                <div class="space-y-0.5">
                                                    <p class="font-medium text-ink-900 dark:text-slate-200 truncate">
                                                        {{ $flyer->original_name ?? 'Flyer Lowongan' }}
                                                    </p>
                                                    <p class="font-mono text-[11px] text-ink-600 dark:text-slate-400">
                                                        {{ $flyer->uploaded_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
                                                    </p>
                                                </div>

                                                <div class="flex items-center gap-1.5">
                                                    <a
                                                        href="{{ $flyer->url() }}"
                                                        download="{{ $flyer->original_name ?? 'flyer-lowongan.jpg' }}"
                                                        class="flex-1 inline-flex items-center justify-center gap-1 min-h-[34px] px-2 rounded-[5px] border border-navy-800 bg-white text-navy-800 text-xs font-semibold hover:bg-navy-100 dark:border-[#5B9BD5] dark:bg-[#16212E] dark:text-[#8BBCE8]"
                                                    >
                                                        <x-icon name="download" class="w-3.5 h-3.5" />
                                                        <span>Unduh</span>
                                                    </a>

                                                    @can('update', $agenda)
                                                        <form
                                                            method="POST"
                                                            action="{{ route('vacancy-flyers.destroy', $flyer) }}"
                                                            onsubmit="return confirm('Hapus foto flyer lowongan ini secara permanen?')"
                                                        >
                                                            @csrf
                                                            @method('DELETE')
                                                            <button
                                                                type="submit"
                                                                aria-label="Hapus flyer lowongan"
                                                                class="inline-flex items-center justify-center min-h-[34px] min-w-[34px] px-2 rounded-[5px] border border-rose-200 text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/60"
                                                            >
                                                                <x-icon name="trash" class="w-3.5 h-3.5" />
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            </figcaption>
                                        </figure>
                                    @endforeach
                                </div>
                            @elseif ($agenda->jobVacancies->isEmpty())
                                <p class="text-xs text-ink-600 dark:text-slate-400">Belum ada foto flyer lowongan yang diunggah.</p>
                            @endif

                            {{-- Inline Upload Tambah Flyer di Halaman Detail --}}
                            @can('update', $agenda)
                                @if ($remainingFlyerSlots > 0)
                                    <form
                                        method="POST"
                                        action="{{ route('agendas.vacancy-flyers.store', $agenda) }}"
                                        enctype="multipart/form-data"
                                        class="pt-3 border-t border-paper-border/70 dark:border-[#273647] space-y-3"
                                        x-data="{
                                            ...photoQueue(5, 10, {{ $agenda->vacancyFlyers->count() }}),
                                            uploading: false
                                        }"
                                        @submit="if (files.length === 0) { $event.preventDefault(); errorMessage = 'Pilih minimal satu foto flyer terlebih dahulu.'; return; } uploading = true;"
                                    >
                                        @csrf
                                        <input type="file" name="vacancy_flyers[]" x-ref="mergedInput" multiple class="hidden" accept="image/jpeg,image/png,image/webp">

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <label
                                                for="detail_flyer_camera"
                                                class="flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-navy-800 bg-navy-100/60 text-navy-900 text-xs sm:text-sm font-semibold hover:bg-navy-100 dark:border-[#5B9BD5] dark:bg-[#1B344D] dark:text-slate-100"
                                            >
                                                <x-icon name="camera" class="w-4 h-4" />
                                                <span>Tambah Flyer (Kamera)</span>
                                                <input id="detail_flyer_camera" type="file" accept="image/*" capture="environment" @change="addFromInput($event)" class="sr-only">
                                            </label>
                                            <label
                                                for="detail_flyer_gallery"
                                                class="flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-paper-subtle text-ink-900 text-xs sm:text-sm font-semibold hover:bg-navy-100 dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200"
                                            >
                                                <x-icon name="photo" class="w-4 h-4" />
                                                <span>Pilih Flyer (Galeri)</span>
                                                <input id="detail_flyer_gallery" type="file" accept="image/jpeg,image/png,image/webp" multiple @change="addFromInput($event)" class="sr-only">
                                            </label>
                                        </div>

                                        <p x-show="errorMessage" x-cloak role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300" x-text="errorMessage"></p>
                                        @error('vacancy_flyers')
                                            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                        @enderror
                                        @error('vacancy_flyers.*')
                                            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                        @enderror

                                        <div x-show="previews.length > 0" x-cloak class="space-y-3">
                                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                                <template x-for="(item, idx) in previews" :key="item.url">
                                                    <div class="relative rounded-[6px] border border-paper-border overflow-hidden dark:border-[#334559]">
                                                        <img :src="item.url" :alt="item.name" width="240" height="180" class="w-full aspect-4/3 object-cover">
                                                        <button
                                                            type="button"
                                                            @click="removeAt(idx)"
                                                            aria-label="Hapus flyer dari antrean"
                                                            class="absolute top-1 right-1 inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-950/75 text-white hover:bg-rose-700"
                                                        >
                                                            <x-icon name="x" class="w-3.5 h-3.5" />
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>
                                            <button
                                                type="submit"
                                                :disabled="uploading"
                                                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[6px] bg-navy-800 text-white text-sm font-semibold hover:bg-navy-900 disabled:opacity-60 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E]"
                                            >
                                                <span x-show="!uploading">Unggah <span x-text="files.length"></span> Flyer</span>
                                                <span x-show="uploading" x-cloak>Mengunggah flyer...</span>
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            @endcan

                            {{-- Lightbox Flyer Lowongan --}}
                            <div
                                x-show="open"
                                x-cloak
                                role="dialog"
                                aria-modal="true"
                                aria-label="Penampil flyer lowongan ukuran penuh"
                                class="fixed inset-0 z-50 flex flex-col bg-slate-950/92 text-white p-3 sm:p-6"
                            >
                                <div class="flex items-center justify-between gap-3 pb-3">
                                    <p class="font-mono text-xs sm:text-sm text-slate-300">
                                        Flyer <span x-text="currentIndex + 1"></span> / <span x-text="items.length"></span>
                                    </p>
                                    <button
                                        type="button"
                                        x-ref="closeBtn"
                                        @click="close()"
                                        aria-label="Tutup penampil flyer"
                                        class="inline-flex h-11 w-11 items-center justify-center rounded-[6px] bg-white/10 text-white hover:bg-white/20"
                                    >
                                        <x-icon name="x" class="w-5 h-5" />
                                    </button>
                                </div>

                                <div class="flex-1 min-h-0 flex items-center justify-center relative">
                                    <button
                                        type="button"
                                        x-show="items.length > 1"
                                        @click="prev()"
                                        aria-label="Flyer sebelumnya"
                                        class="absolute left-0 sm:left-2 z-10 inline-flex h-11 w-11 items-center justify-center rounded-full bg-slate-900/80 text-white hover:bg-slate-800"
                                    >
                                        <x-icon name="chevron-left" class="w-5 h-5" />
                                    </button>

                                    <template x-if="current">
                                        <img
                                            :src="current.url"
                                            :alt="current.name"
                                            class="max-h-[75vh] max-w-full rounded-[6px] object-contain"
                                        >
                                    </template>

                                    <button
                                        type="button"
                                        x-show="items.length > 1"
                                        @click="next()"
                                        aria-label="Flyer berikutnya"
                                        class="absolute right-0 sm:right-2 z-10 inline-flex h-11 w-11 items-center justify-center rounded-full bg-slate-900/80 text-white hover:bg-slate-800"
                                    >
                                        <x-icon name="chevron-right" class="w-5 h-5" />
                                    </button>
                                </div>

                                <template x-if="current">
                                    <div class="pt-3 text-center text-xs sm:text-sm text-slate-200 space-y-0.5">
                                        <p class="font-medium" x-text="current.name + ' · ' + current.uploaded_at"></p>
                                        <p class="font-mono text-xs text-slate-400" x-text="current.dimensions + ' · ' + current.size"></p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Tabel Posisi Manual (jika ada) --}}
                        @if ($agenda->jobVacancies->isNotEmpty())
                            <div class="space-y-2.5 pt-2 border-t border-paper-border/70 dark:border-[#273647]">
                                <h4 class="text-xs font-semibold text-ink-600 dark:text-slate-300">
                                    Daftar Posisi Terstruktur ({{ $agenda->jobVacancies->count() }} Posisi)
                                </h4>
                                <div class="overflow-x-auto rounded-[8px] border border-paper-border dark:border-[#273647]">
                                    <table class="w-full text-left text-sm border-collapse">
                                        <thead class="bg-paper-subtle text-xs font-semibold text-ink-700 dark:bg-[#1E2C3C] dark:text-slate-300">
                                            <tr>
                                                <th class="px-4 py-3">Posisi</th>
                                                <th class="px-4 py-3 text-right">Kuota</th>
                                                <th class="px-4 py-3">Kualifikasi</th>
                                                <th class="px-4 py-3">Lokasi Kerja</th>
                                                <th class="px-4 py-3">Batas Lamaran</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-paper-border dark:divide-[#273647]">
                                            @foreach ($agenda->jobVacancies as $vacancy)
                                                <tr class="align-top bg-white dark:bg-[#16212E]">
                                                    <td class="px-4 py-3 font-semibold text-ink-900 dark:text-slate-100 whitespace-nowrap">{{ $vacancy->position }}</td>
                                                    <td class="px-4 py-3 text-right font-mono font-semibold text-navy-800 dark:text-[#8BBCE8] whitespace-nowrap">{{ $vacancy->quota }}</td>
                                                    <td class="px-4 py-3 text-ink-800 dark:text-slate-200 min-w-[220px] whitespace-pre-line">{{ $vacancy->qualifications }}</td>
                                                    <td class="px-4 py-3 text-ink-700 dark:text-slate-300 whitespace-nowrap">{{ $vacancy->work_location ?: '-' }}</td>
                                                    <td class="px-4 py-3 font-mono text-xs text-ink-700 dark:text-slate-300 whitespace-nowrap">
                                                        {{ $vacancy->deadline ? $vacancy->deadline->locale('id')->translatedFormat('d M Y') : '-' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </section>
        @elseif ($agenda->category?->form_type === 'lainnya' && $agenda->otherActivity)
            <section class="kanda-card p-5 sm:p-6 space-y-4" aria-label="Uraian Kegiatan Lainnya">
                <h2 class="text-base font-bold text-ink-900 dark:text-slate-100 pb-3 border-b border-paper-border dark:border-[#273647]">
                    Uraian &amp; Hasil Kegiatan
                </h2>
                <div class="text-sm space-y-4">
                    <div>
                        <h3 class="text-xs font-semibold text-ink-500 dark:text-slate-400 mb-1.5">Uraian Kegiatan</h3>
                        <div class="whitespace-pre-line text-ink-900 dark:text-slate-100 leading-relaxed">{{ $agenda->otherActivity->description }}</div>
                    </div>
                    @if ($agenda->otherActivity->result)
                        <div class="pt-3 border-t border-paper-border dark:border-[#273647]">
                            <h3 class="text-xs font-semibold text-ink-500 dark:text-slate-400 mb-1.5">Hasil Kegiatan</h3>
                            <div class="whitespace-pre-line text-ink-900 dark:text-slate-100 leading-relaxed">{{ $agenda->otherActivity->result }}</div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- Photo Documentation Gallery + Lightbox + Inline Uploader --}}
        <section
            class="kanda-card p-5 sm:p-6 space-y-5"
            x-data="photoLightbox(@js($lightboxItems))"
            @keydown.escape.window="if (open) close()"
            @keydown.arrow-left.window="if (open) prev()"
            @keydown.arrow-right.window="if (open) next()"
            aria-label="Dokumentasi Foto"
        >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-paper-border dark:border-[#273647]">
                <div>
                    <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">
                        Dokumentasi Foto (<span class="font-mono">{{ $agenda->photos->count() }}</span>/20)
                    </h2>
                    <p class="text-xs text-ink-600 dark:text-slate-400 mt-0.5">
                        Setiap foto memuat watermark waktu server WITA, nama pengunggah, dan judul kegiatan.
                    </p>
                </div>
            </div>

            @if ($agenda->photos->isEmpty())
                <div class="rounded-[8px] border border-dashed border-paper-border bg-paper-subtle p-6 text-center dark:border-[#334559] dark:bg-[#0F1720]">
                    <p class="text-sm font-medium text-ink-700 dark:text-slate-300">Belum ada foto dokumentasi pada agenda ini.</p>
                    @can('update', $agenda)
                        <p class="mt-1 text-xs text-ink-500 dark:text-slate-400">Gunakan tombol kamera atau galeri di bawah untuk menambahkan foto.</p>
                    @endcan
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
                    @foreach ($agenda->photos as $index => $photo)
                        <figure class="rounded-[8px] border border-paper-border overflow-hidden bg-paper dark:border-[#334559] dark:bg-[#0F1720] flex flex-col">
                            <button
                                type="button"
                                @click="show({{ $index }})"
                                aria-label="Lihat ukuran penuh foto dokumentasi {{ $index + 1 }}"
                                class="block w-full text-left focus-visible:outline-offset-[-2px]"
                            >
                                <img
                                    src="{{ $photo->thumbnailUrl() }}"
                                    alt="Foto dokumentasi {{ $agenda->title }} ({{ $photo->uploaded_at?->timezone('Asia/Makassar')->format('H:i') }} WITA)"
                                    width="400"
                                    height="300"
                                    loading="lazy"
                                    class="w-full aspect-4/3 object-cover hover:opacity-90 transition-opacity"
                                >
                            </button>
                            <figcaption class="p-2.5 flex-1 flex flex-col justify-between gap-2 text-xs">
                                <div class="space-y-0.5">
                                    <p class="font-mono text-[11px] text-ink-700 dark:text-slate-300">
                                        {{ $photo->uploaded_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
                                    </p>
                                    <p class="text-[11px] text-ink-500 dark:text-slate-400 truncate">
                                        Oleh: {{ $photo->uploader?->name }}
                                    </p>
                                </div>

                                @can('update', $agenda)
                                    <form
                                        method="POST"
                                        action="{{ route('photos.destroy', $photo) }}"
                                        onsubmit="return confirm('Hapus foto dokumentasi ini secara permanen?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="w-full inline-flex items-center justify-center gap-1 min-h-[34px] px-2 rounded-[5px] border border-rose-200 text-rose-700 text-xs font-semibold hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/60"
                                        >
                                            <x-icon name="trash" class="w-3.5 h-3.5" />
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                @endcan
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif

            {{-- Tambah Foto dari Halaman Detail (policy update) --}}
            @can('update', $agenda)
                @if ($remainingPhotoSlots > 0)
                    <form
                        method="POST"
                        action="{{ route('agendas.photos.store', $agenda) }}"
                        enctype="multipart/form-data"
                        class="pt-4 border-t border-paper-border dark:border-[#273647] space-y-3"
                        x-data="{
                            ...photoQueue(10, 20, {{ $agenda->photos->count() }}),
                            uploading: false
                        }"
                        @submit="if (files.length === 0) { $event.preventDefault(); errorMessage = 'Pilih minimal satu foto terlebih dahulu.'; return; } uploading = true;"
                    >
                        @csrf
                        <h3 class="text-sm font-semibold text-ink-900 dark:text-slate-100">Tambah Foto Dokumentasi</h3>
                        <input type="file" name="photos[]" x-ref="mergedInput" multiple class="hidden" accept="image/jpeg,image/png,image/webp">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label
                                for="detail_camera_input"
                                class="flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-navy-800 bg-navy-100/60 text-navy-900 text-sm font-semibold hover:bg-navy-100 dark:border-[#5B9BD5] dark:bg-[#1B344D] dark:text-slate-100"
                            >
                                <x-icon name="camera" class="w-4 h-4" />
                                <span>Ambil Foto (Kamera)</span>
                                <input id="detail_camera_input" type="file" accept="image/*" capture="environment" @change="addFromInput($event)" class="sr-only">
                            </label>
                            <label
                                for="detail_gallery_input"
                                class="flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-paper text-ink-800 text-sm font-semibold hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200"
                            >
                                <x-icon name="photo" class="w-4 h-4" />
                                <span>Pilih dari Galeri</span>
                                <input id="detail_gallery_input" type="file" accept="image/jpeg,image/png,image/webp" multiple @change="addFromInput($event)" class="sr-only">
                            </label>
                        </div>

                        <p x-show="errorMessage" x-cloak role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300" x-text="errorMessage"></p>
                        @error('photos')
                            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror
                        @error('photos.*')
                            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror

                        <div x-show="previews.length > 0" x-cloak class="space-y-3">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <template x-for="(item, idx) in previews" :key="item.url">
                                    <div class="relative rounded-[6px] border border-paper-border overflow-hidden dark:border-[#334559]">
                                        <img :src="item.url" :alt="item.name" width="240" height="180" class="w-full aspect-4/3 object-cover">
                                        <button
                                            type="button"
                                            @click="removeAt(idx)"
                                            aria-label="Hapus foto dari antrean"
                                            class="absolute top-1 right-1 inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-950/75 text-white hover:bg-rose-700"
                                        >
                                            <x-icon name="x" class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </template>
                            </div>

                            <button
                                type="submit"
                                :disabled="uploading"
                                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[6px] bg-navy-800 text-white text-sm font-semibold hover:bg-navy-900 disabled:opacity-60 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E]"
                            >
                                <span x-show="!uploading">Unggah <span x-text="files.length"></span> Foto</span>
                                <span x-show="uploading" x-cloak>Mengunggah &amp; memproses watermark...</span>
                            </button>
                        </div>
                    </form>
                @else
                    <p class="text-xs text-ink-500 dark:text-slate-400">
                        Kuota maksimal 20 foto untuk agenda ini sudah penuh. Hapus foto lama untuk mengunggah foto baru.
                    </p>
                @endif
            @endcan

            {{-- Alpine.js Photo Lightbox --}}
            <div
                x-show="open"
                x-cloak
                role="dialog"
                aria-modal="true"
                aria-label="Penampil foto ukuran penuh"
                class="fixed inset-0 z-50 flex flex-col bg-slate-950/92 text-white p-3 sm:p-6"
            >
                <div class="flex items-center justify-between gap-3 pb-3">
                    <p class="font-mono text-xs sm:text-sm text-slate-300">
                        Foto <span x-text="currentIndex + 1"></span> / <span x-text="items.length"></span>
                    </p>
                    <button
                        type="button"
                        x-ref="closeBtn"
                        @click="close()"
                        aria-label="Tutup penampil foto"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-[6px] bg-white/10 text-white hover:bg-white/20"
                    >
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <div class="flex-1 min-h-0 flex items-center justify-center relative">
                    <button
                        type="button"
                        x-show="items.length > 1"
                        @click="prev()"
                        aria-label="Foto sebelumnya"
                        class="absolute left-0 sm:left-2 z-10 inline-flex h-11 w-11 items-center justify-center rounded-full bg-slate-900/80 text-white hover:bg-slate-800"
                    >
                        <x-icon name="chevron-left" class="w-5 h-5" />
                    </button>

                    <template x-if="current">
                        <img
                            :src="current.url"
                            :alt="current.name"
                            class="max-h-[75vh] max-w-full rounded-[6px] object-contain"
                        >
                    </template>

                    <button
                        type="button"
                        x-show="items.length > 1"
                        @click="next()"
                        aria-label="Foto berikutnya"
                        class="absolute right-0 sm:right-2 z-10 inline-flex h-11 w-11 items-center justify-center rounded-full bg-slate-900/80 text-white hover:bg-slate-800"
                    >
                        <x-icon name="chevron-right" class="w-5 h-5" />
                    </button>
                </div>

                <template x-if="current">
                    <div class="pt-3 text-center text-xs sm:text-sm text-slate-200 space-y-0.5">
                        <p class="font-medium" x-text="current.uploaded_at + ' · Oleh: ' + current.uploader"></p>
                        <p class="font-mono text-xs text-slate-400" x-text="current.dimensions + ' · ' + current.size"></p>
                    </div>
                </template>
            </div>
        </section>

        {{-- Document Attachments Section --}}
        <section class="kanda-card p-5 sm:p-6 space-y-5" aria-label="Lampiran Dokumen">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-paper-border dark:border-[#273647]">
                <div>
                    <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">
                        Lampiran Dokumen (<span class="font-mono">{{ $agenda->documents->count() }}</span>/10)
                    </h2>
                    <p class="text-xs text-ink-600 dark:text-slate-400 mt-0.5">
                        Berkas pendukung kegiatan (PDF, Word, Excel, PowerPoint, CSV, atau teks) tersimpan aman dengan kontrol akses akun.
                    </p>
                </div>
            </div>

            @if ($agenda->documents->isEmpty())
                <div class="rounded-[8px] border border-dashed border-paper-border bg-paper-subtle p-6 text-center dark:border-[#334559] dark:bg-[#0F1720]">
                    <p class="text-sm font-medium text-ink-700 dark:text-slate-300">Belum ada dokumen lampiran pada agenda ini.</p>
                    @can('update', $agenda)
                        <p class="mt-1 text-xs text-ink-500 dark:text-slate-400">Gunakan tombol di bawah untuk melampirkan surat, notulensi PDF, daftar hadir, atau berkas lainnya.</p>
                    @endcan
                </div>
            @else
                <ul class="space-y-2.5">
                    @foreach ($agenda->documents as $document)
                        <li class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-[8px] border border-paper-border bg-paper-subtle p-3.5 dark:border-[#334559] dark:bg-[#0F1720]">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="inline-flex shrink-0 items-center justify-center rounded-[5px] border px-2 py-1 font-mono text-[11px] font-bold uppercase {{ $document->badgeClasses() }}">
                                    {{ $document->extension }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink-900 dark:text-slate-100 break-all">
                                        {{ $document->original_name }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-ink-600 dark:text-slate-400 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                        <span class="font-mono">{{ $document->formattedSize() }}</span>
                                        <span>&middot;</span>
                                        <span class="font-mono">{{ $document->uploaded_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</span>
                                        <span>&middot;</span>
                                        <span>Oleh: {{ $document->uploader?->name ?? '-' }}</span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($document->isPdf())
                                    <a
                                        href="{{ route('documents.download', ['document' => $document, 'preview' => 1]) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3 rounded-[6px] border border-paper-border bg-white text-xs font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#16212E] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                                    >
                                        <x-icon name="external-link" class="w-3.5 h-3.5" />
                                        <span>Lihat PDF</span>
                                    </a>
                                @endif

                                <a
                                    href="{{ route('documents.download', $document) }}"
                                    class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3 rounded-[6px] border border-navy-800 bg-white text-xs font-semibold text-navy-800 hover:bg-navy-100 dark:border-[#5B9BD5] dark:bg-[#16212E] dark:text-[#8BBCE8] dark:hover:bg-[#1E354D]"
                                >
                                    <x-icon name="download" class="w-3.5 h-3.5" />
                                    <span>Unduh</span>
                                </a>

                                @can('update', $agenda)
                                    <form
                                        method="POST"
                                        action="{{ route('documents.destroy', $document) }}"
                                        onsubmit="return confirm('Hapus dokumen lampiran ini secara permanen?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex items-center justify-center gap-1 min-h-[40px] px-3 rounded-[6px] border border-rose-200 text-rose-700 text-xs font-semibold hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/60"
                                        >
                                            <x-icon name="trash" class="w-3.5 h-3.5" />
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- Tambah Dokumen dari Halaman Detail (policy update) --}}
            @can('update', $agenda)
                @if ($remainingDocumentSlots > 0)
                    <form
                        method="POST"
                        action="{{ route('agendas.documents.store', $agenda) }}"
                        enctype="multipart/form-data"
                        class="pt-4 border-t border-paper-border dark:border-[#273647] space-y-3"
                        x-data="{
                            ...documentQueue(5, 10, {{ $agenda->documents->count() }}),
                            uploading: false
                        }"
                        @submit="if (files.length === 0) { $event.preventDefault(); errorMessage = 'Pilih minimal satu dokumen terlebih dahulu.'; return; } uploading = true;"
                    >
                        @csrf
                        <h3 class="text-sm font-semibold text-ink-900 dark:text-slate-100">Tambah Lampiran Dokumen</h3>
                        <input
                            type="file"
                            name="documents[]"
                            x-ref="mergedInput"
                            multiple
                            class="hidden"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt"
                        >

                        <div>
                            <label
                                for="detail_documents_input"
                                class="flex sm:inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-paper-subtle text-ink-900 text-sm font-semibold hover:bg-navy-100 dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                            >
                                <x-icon name="paperclip" class="w-4 h-4" />
                                <span>Pilih Dokumen (PDF, Office, CSV, TXT)</span>
                                <input
                                    id="detail_documents_input"
                                    type="file"
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt"
                                    multiple
                                    @change="addFromInput($event)"
                                    class="sr-only"
                                >
                            </label>
                        </div>

                        <p x-show="errorMessage" x-cloak role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300" x-text="errorMessage"></p>
                        @error('documents')
                            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror
                        @error('documents.*')
                            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror

                        <div x-show="items.length > 0" x-cloak class="space-y-3">
                            <ul class="space-y-2">
                                <template x-for="(doc, idx) in items" :key="doc.key">
                                    <li class="flex items-center justify-between gap-2.5 rounded-[6px] border border-paper-border bg-paper-subtle px-3 py-2 text-xs dark:border-[#334559] dark:bg-[#0F1720]">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="font-mono font-bold text-navy-900 dark:text-[#8BBCE8]" x-text="doc.ext"></span>
                                            <span class="truncate text-ink-900 dark:text-slate-100" x-text="doc.name"></span>
                                            <span class="font-mono text-ink-500 dark:text-slate-400 shrink-0" x-text="'(' + doc.sizeLabel + ')'"></span>
                                        </div>
                                        <button
                                            type="button"
                                            @click="removeAt(idx)"
                                            aria-label="Hapus dokumen dari antrean"
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] text-ink-600 hover:bg-rose-50 hover:text-rose-700 dark:text-slate-300"
                                        >
                                            <x-icon name="x" class="w-3.5 h-3.5" />
                                        </button>
                                    </li>
                                </template>
                            </ul>

                            <button
                                type="submit"
                                :disabled="uploading"
                                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[6px] bg-navy-800 text-white text-sm font-semibold hover:bg-navy-900 disabled:opacity-60 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E]"
                            >
                                <span x-show="!uploading">Unggah <span x-text="files.length"></span> Dokumen</span>
                                <span x-show="uploading" x-cloak>Mengunggah dokumen...</span>
                            </button>
                        </div>
                    </form>
                @else
                    <p class="text-xs text-ink-500 dark:text-slate-400">
                        Kuota maksimal 10 dokumen untuk agenda ini sudah penuh. Hapus dokumen lama untuk mengunggah berkas baru.
                    </p>
                @endif
            @endcan
        </section>

        {{-- Audit Metadata Footer (PRD 4.6) --}}
        <section class="rounded-[8px] border border-paper-border bg-paper-subtle/70 px-4 py-3 text-xs text-ink-600 dark:border-[#273647] dark:bg-[#16212E] dark:text-slate-400 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
            <p>
                Dibuat oleh <strong class="font-semibold text-ink-800 dark:text-slate-200">{{ $agenda->user?->name }}</strong>
                pada <span class="font-mono">{{ $agenda->created_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA</span>
            </p>
            <p>
                Terakhir diubah <span class="font-mono">{{ $agenda->updated_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA</span>
                @if ($agenda->updatedByUser)
                    oleh <strong class="font-semibold text-ink-800 dark:text-slate-200">{{ $agenda->updatedByUser->name }}</strong>
                @endif
            </p>
        </section>

        {{-- Delete Confirmation Modal (PRD 3.3, R-26, R-32) --}}
        @can('delete', $agenda)
            <div
                x-show="deleteModalOpen"
                x-cloak
                role="dialog"
                aria-modal="true"
                aria-labelledby="delete-agenda-title"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <div class="fixed inset-0 bg-slate-950/60" @click="closeDeleteModal()" aria-hidden="true"></div>
                <div class="relative z-10 w-full max-w-md kanda-card p-6 shadow-xl space-y-4">
                    <h2 id="delete-agenda-title" class="text-lg font-bold text-ink-900 dark:text-slate-100">
                        Hapus Agenda Ini?
                    </h2>
                    <p class="text-sm text-ink-600 dark:text-slate-300 leading-relaxed">
                        Agenda <strong class="font-semibold text-ink-900 dark:text-slate-100">"{{ $agenda->title }}"</strong> akan dihapus dari daftar harian. Data tersimpan sebagai arsip terhapus (soft delete).
                    </p>
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            x-ref="cancelDeleteBtn"
                            @click="closeDeleteModal()"
                            class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-white text-sm font-semibold text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200"
                        >
                            Batal
                        </button>
                        <form method="POST" action="{{ route('agendas.destroy', $agenda) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-4 rounded-[6px] bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800"
                            >
                                Ya, Hapus Agenda
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endcan
    </div>
@endsection
