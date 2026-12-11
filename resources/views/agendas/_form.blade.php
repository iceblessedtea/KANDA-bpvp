@php
    $isEdit = isset($agenda);

    $initialCategoryId = old('category_id', $isEdit ? $agenda->category_id : ($categories->first()?->id ?? ''));
    $matchedCat = $categories->firstWhere('id', (int) $initialCategoryId);
    $initialFormType = $matchedCat?->form_type ?? '';

    $initialHasVacancy = old('guest.has_job_vacancy') !== null
        ? filter_var(old('guest.has_job_vacancy'), FILTER_VALIDATE_BOOLEAN)
        : (bool) ($isEdit ? $agenda->guestVisit?->has_job_vacancy : false);

    $oldVacancies = old('vacancies');
    if (is_array($oldVacancies)) {
        $initialVacancies = array_values(array_map(fn ($v) => [
            'position' => (string) ($v['position'] ?? ''),
            'quota' => $v['quota'] ?? 1,
            'qualifications' => (string) ($v['qualifications'] ?? ''),
            'work_location' => (string) ($v['work_location'] ?? ''),
            'deadline' => (string) ($v['deadline'] ?? ''),
        ], $oldVacancies));
    } elseif ($isEdit && $agenda->jobVacancies->isNotEmpty()) {
        $initialVacancies = $agenda->jobVacancies->map(fn ($v) => [
            'position' => $v->position,
            'quota' => $v->quota,
            'qualifications' => $v->qualifications,
            'work_location' => (string) ($v->work_location ?? ''),
            'deadline' => $v->deadline ? $v->deadline->format('Y-m-d') : '',
        ])->values()->all();
    } else {
        $initialVacancies = [];
    }

    $categoryPayload = $categories->map(fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'form_type' => $c->form_type,
    ])->values()->all();

    $startedAtValue = old(
        'started_at',
        $isEdit
            ? $agenda->started_at?->timezone('Asia/Makassar')->format('Y-m-d\TH:i')
            : $defaultStartedAt
    );

    $endedAtValue = old(
        'ended_at',
        $isEdit && $agenda->ended_at
            ? $agenda->ended_at->timezone('Asia/Makassar')->format('Y-m-d\TH:i')
            : ''
    );

    $existingPhotoCount = $isEdit ? $agenda->photos->count() : 0;
    $existingDocumentCount = $isEdit ? $agenda->documents->count() : 0;
    $existingFlyerCount = $isEdit ? $agenda->vacancyFlyers->count() : 0;
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('agendas.update', $agenda) : route('agendas.store') }}"
    enctype="multipart/form-data"
    class="space-y-6"
    x-data="agendaForm({
        categories: @js($categoryPayload),
        initialCategoryId: @js((string) $initialCategoryId),
        originalCategoryId: @js($isEdit ? (string) $agenda->category_id : ''),
        isEdit: @js($isEdit),
        initialFormType: @js($initialFormType),
        initialHasJobVacancy: @js($initialHasVacancy),
        initialVacancies: @js($initialVacancies),
    })"
    @submit="onSubmit($event)"
    novalidate
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-[8px] border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-950 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-100">
            <p class="font-semibold">Terdapat isian yang perlu diperbaiki:</p>
            <ul class="mt-1.5 list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bagian 1: Informasi Umum --}}
    <section class="kanda-card kanda-card-ruled p-5 sm:p-6 space-y-5">
        <div>
            <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">1. Informasi Umum</h2>
            <p class="mt-0.5 text-xs sm:text-sm text-ink-600 dark:text-slate-300">
                Waktu kegiatan menggunakan zona waktu WITA (Asia/Makassar).
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="started_at" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Waktu Mulai <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
                </label>
                <input
                    id="started_at"
                    type="datetime-local"
                    name="started_at"
                    value="{{ $startedAtValue }}"
                    required
                    class="kanda-input font-mono text-sm @error('started_at') border-rose-500 @enderror"
                >
                @error('started_at')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="ended_at" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Waktu Selesai <span class="font-normal text-ink-500 dark:text-slate-400">(opsional)</span>
                </label>
                <input
                    id="ended_at"
                    type="datetime-local"
                    name="ended_at"
                    value="{{ $endedAtValue }}"
                    class="kanda-input font-mono text-sm @error('ended_at') border-rose-500 @enderror"
                >
                @error('ended_at')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="title" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                Judul Kegiatan <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
            </label>
            <input
                id="title"
                type="text"
                name="title"
                maxlength="200"
                required
                value="{{ old('title', $isEdit ? $agenda->title : '') }}"
                placeholder="Contoh: Rapat Koordinasi Pelatihan Kejuruan Las"
                class="kanda-input @error('title') border-rose-500 @enderror"
            >
            @error('title')
                <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="location" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                Lokasi <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
            </label>
            <input
                id="location"
                type="text"
                name="location"
                maxlength="200"
                required
                value="{{ old('location', $isEdit ? $agenda->location : '') }}"
                placeholder="Contoh: Ruang Rapat Utama Lt. 2 BPVP Kendari"
                class="kanda-input @error('location') border-rose-500 @enderror"
            >
            @error('location')
                <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
        </div>

        <fieldset>
            <legend class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-2">
                Kategori Kegiatan <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
            </legend>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                @foreach ($categories as $cat)
                    <label
                        for="cat_{{ $cat->id }}"
                        :class="selectedCategoryId === '{{ $cat->id }}'
                            ? 'border-navy-800 bg-navy-100/70 ring-1 ring-navy-800 dark:border-[#5B9BD5] dark:bg-[#1E354D] dark:ring-[#5B9BD5]'
                            : 'border-paper-border bg-paper hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:hover:bg-[#1E2C3C]'"
                        class="flex items-start gap-3 min-h-[56px] p-3 rounded-[8px] border transition-colors"
                    >
                        <input
                            id="cat_{{ $cat->id }}"
                            type="radio"
                            name="category_id"
                            value="{{ $cat->id }}"
                            data-form-type="{{ $cat->form_type }}"
                            :checked="selectedCategoryId === '{{ $cat->id }}'"
                            @change="selectCategory('{{ $cat->id }}')"
                            class="mt-1 h-4 w-4 text-navy-800 border-slate-400 focus:ring-accent-600"
                        >
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink-900 dark:text-slate-100 leading-snug">
                                {{ $cat->name }}
                                @unless ($cat->is_active)
                                    <span class="text-xs font-normal text-ink-500 dark:text-slate-400">(Nonaktif)</span>
                                @endunless
                            </span>
                            <span class="block text-xs text-ink-600 dark:text-slate-400 mt-0.5">
                                {{ $cat->formTypeLabel() }}
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>

            @error('category_id')
                <p role="alert" class="mt-1.5 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror

            <div
                x-show="categoryWarning"
                x-cloak
                role="alert"
                class="mt-3 flex items-start gap-2.5 rounded-[8px] border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs sm:text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-100"
            >
                <x-icon name="alert" class="w-4 h-4 shrink-0 mt-0.5" />
                <p>Perhatian: Data detail kategori sebelumnya akan dihapus saat perubahan ini disimpan.</p>
            </div>
        </fieldset>
    </section>

    {{-- Bagian 2A: Form Dinamis Kategori RAPAT --}}
    <section
        x-show="formType === 'rapat'"
        x-cloak
        class="kanda-card p-5 sm:p-6 space-y-4"
        aria-label="Detail Rapat"
    >
        <div>
            <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">2. Detail Rapat &amp; Notulensi</h2>
            <p class="mt-0.5 text-xs sm:text-sm text-ink-600 dark:text-slate-300">
                Catat pimpinan rapat, peserta yang hadir, pokok pembahasan, keputusan, dan tindak lanjut.
            </p>
        </div>

        <div>
            <label for="meeting_chairperson" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                Pimpinan Rapat <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
            </label>
            <input
                id="meeting_chairperson"
                type="text"
                name="meeting[chairperson]"
                maxlength="150"
                :disabled="formType !== 'rapat'"
                value="{{ old('meeting.chairperson', $isEdit ? $agenda->meeting?->chairperson : '') }}"
                placeholder="Nama atau jabatan pimpinan rapat"
                class="kanda-input @error('meeting.chairperson') border-rose-500 @enderror"
            >
            @error('meeting.chairperson')
                <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="meeting_participants" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                Daftar Peserta <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
            </label>
            <textarea
                id="meeting_participants"
                name="meeting[participants]"
                rows="4"
                :disabled="formType !== 'rapat'"
                placeholder="Tuliskan satu nama atau unit peserta per baris"
                class="kanda-input py-2.5 @error('meeting.participants') border-rose-500 @enderror"
            >{{ old('meeting.participants', $isEdit ? $agenda->meeting?->participants : '') }}</textarea>
            @error('meeting.participants')
                <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="meeting_discussion" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                Notulensi / Pembahasan <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
            </label>
            <textarea
                id="meeting_discussion"
                name="meeting[discussion]"
                rows="5"
                :disabled="formType !== 'rapat'"
                placeholder="Ringkasan pokok bahasan rapat"
                class="kanda-input py-2.5 @error('meeting.discussion') border-rose-500 @enderror"
            >{{ old('meeting.discussion', $isEdit ? $agenda->meeting?->discussion : '') }}</textarea>
            @error('meeting.discussion')
                <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="meeting_decisions" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Keputusan Rapat <span class="font-normal text-ink-500 dark:text-slate-400">(opsional)</span>
                </label>
                <textarea
                    id="meeting_decisions"
                    name="meeting[decisions]"
                    rows="3"
                    :disabled="formType !== 'rapat'"
                    placeholder="Poin keputusan yang disepakati"
                    class="kanda-input py-2.5 @error('meeting.decisions') border-rose-500 @enderror"
                >{{ old('meeting.decisions', $isEdit ? $agenda->meeting?->decisions : '') }}</textarea>
                @error('meeting.decisions')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="meeting_follow_ups" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Tindak Lanjut <span class="font-normal text-ink-500 dark:text-slate-400">(opsional)</span>
                </label>
                <textarea
                    id="meeting_follow_ups"
                    name="meeting[follow_ups]"
                    rows="3"
                    :disabled="formType !== 'rapat'"
                    placeholder="Langkah tindak lanjut dan penanggung jawab"
                    class="kanda-input py-2.5 @error('meeting.follow_ups') border-rose-500 @enderror"
                >{{ old('meeting.follow_ups', $isEdit ? $agenda->meeting?->follow_ups : '') }}</textarea>
                @error('meeting.follow_ups')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    {{-- Bagian 2B: Form Dinamis Kategori TAMU PERUSAHAAN --}}
    <section
        x-show="formType === 'tamu'"
        x-cloak
        class="kanda-card p-5 sm:p-6 space-y-5"
        aria-label="Detail Kunjungan Tamu Perusahaan"
    >
        <div>
            <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">2. Detail Kunjungan Tamu Perusahaan</h2>
            <p class="mt-0.5 text-xs sm:text-sm text-ink-600 dark:text-slate-300">
                Catat identitas perusahaan, perwakilan yang hadir, keperluan, serta info lowongan kerja jika tersedia.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label for="guest_company_name" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Nama Perusahaan / Instansi Mitra <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
                </label>
                <input
                    id="guest_company_name"
                    type="text"
                    name="guest[company_name]"
                    maxlength="200"
                    :disabled="formType !== 'tamu'"
                    value="{{ old('guest.company_name', $isEdit ? $agenda->guestVisit?->company_name : '') }}"
                    placeholder="Nama perusahaan atau lembaga mitra"
                    class="kanda-input @error('guest.company_name') border-rose-500 @enderror"
                >
                @error('guest.company_name')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="guest_representative_name" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Nama Perwakilan <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
                </label>
                <input
                    id="guest_representative_name"
                    type="text"
                    name="guest[representative_name]"
                    maxlength="150"
                    :disabled="formType !== 'tamu'"
                    value="{{ old('guest.representative_name', $isEdit ? $agenda->guestVisit?->representative_name : '') }}"
                    placeholder="Nama perwakilan tamu"
                    class="kanda-input @error('guest.representative_name') border-rose-500 @enderror"
                >
                @error('guest.representative_name')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="guest_representative_position" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Jabatan Perwakilan <span class="font-normal text-ink-500 dark:text-slate-400">(opsional)</span>
                </label>
                <input
                    id="guest_representative_position"
                    type="text"
                    name="guest[representative_position]"
                    maxlength="100"
                    :disabled="formType !== 'tamu'"
                    value="{{ old('guest.representative_position', $isEdit ? $agenda->guestVisit?->representative_position : '') }}"
                    placeholder="Contoh: HR Manager"
                    class="kanda-input @error('guest.representative_position') border-rose-500 @enderror"
                >
                @error('guest.representative_position')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="guest_representative_contact" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Kontak Perwakilan (No. HP / Email) <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
                </label>
                <input
                    id="guest_representative_contact"
                    type="text"
                    name="guest[representative_contact]"
                    maxlength="100"
                    :disabled="formType !== 'tamu'"
                    value="{{ old('guest.representative_contact', $isEdit ? $agenda->guestVisit?->representative_contact : '') }}"
                    placeholder="Nomor telepon atau alamat email kontak"
                    class="kanda-input @error('guest.representative_contact') border-rose-500 @enderror"
                >
                @error('guest.representative_contact')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="guest_purpose" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                    Keperluan Kunjungan <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
                </label>
                <textarea
                    id="guest_purpose"
                    name="guest[purpose]"
                    rows="4"
                    :disabled="formType !== 'tamu'"
                    placeholder="Jelaskan maksud kunjungan dan poin pembicaraan"
                    class="kanda-input py-2.5 @error('guest.purpose') border-rose-500 @enderror"
                >{{ old('guest.purpose', $isEdit ? $agenda->guestVisit?->purpose : '') }}</textarea>
                @error('guest.purpose')
                    <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Toggle Info Lowongan Kerja --}}
        <div class="pt-4 border-t border-paper-border dark:border-[#273647]">
            <input type="hidden" name="guest[has_job_vacancy]" :value="hasJobVacancy ? '1' : '0'" :disabled="formType !== 'tamu'">

            <div class="flex items-center justify-between gap-4 rounded-[8px] border border-paper-border bg-paper-subtle p-3.5 dark:border-[#334559] dark:bg-[#0F1720]">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-[6px] bg-accent-100 text-accent-700 dark:bg-amber-950/70 dark:text-amber-300">
                        <x-icon name="briefcase" class="w-5 h-5" />
                    </span>
                    <div>
                        <p id="vacancy-toggle-label" class="text-sm font-semibold text-ink-900 dark:text-slate-100">
                            Ada Info Lowongan Kerja?
                        </p>
                        <p class="text-xs text-ink-600 dark:text-slate-400 mt-0.5">
                            Aktifkan untuk mengunggah foto flyer lowongan atau mencatat daftar posisi bagi tim penempatan alumni.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    role="switch"
                    aria-labelledby="vacancy-toggle-label"
                    :aria-checked="hasJobVacancy.toString()"
                    @click="toggleVacancy()"
                    :class="hasJobVacancy ? 'bg-accent-600' : 'bg-slate-300 dark:bg-slate-700'"
                    class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors"
                >
                    <span
                        :class="hasJobVacancy ? 'translate-x-6' : 'translate-x-1'"
                        class="inline-block h-5 w-5 rounded-full bg-white shadow-xs transition-transform"
                    ></span>
                </button>
            </div>

            @error('vacancies')
                <p role="alert" class="mt-2 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror

            {{-- Konten Info Lowongan: Foto Flyer (Cepat) + Opsional Input Manual --}}
            <div x-show="hasJobVacancy" x-cloak class="mt-4 space-y-5">
                {{-- A. Foto Flyer Lowongan --}}
                <div
                    class="rounded-[8px] border border-paper-border bg-paper-subtle p-4 space-y-3 dark:border-[#334559] dark:bg-[#0F1720]"
                    x-data="photoQueue(5, 10, {{ $existingFlyerCount }})"
                >
                    <div>
                        <h3 class="text-sm font-bold text-ink-900 dark:text-slate-100">
                            Foto Flyer Lowongan (Cara Cepat)
                        </h3>
                        <p class="mt-0.5 text-xs text-ink-600 dark:text-slate-400">
                            Jika perusahaan membawa poster/brosur lowongan, langsung foto atau pilih dari galeri tanpa perlu mengetik posisi satu per satu. Disimpan tajam tanpa watermark agar teks flyer tetap terbaca.
                        </p>
                    </div>

                    <input
                        type="file"
                        name="vacancy_flyers[]"
                        x-ref="mergedInput"
                        multiple
                        class="hidden"
                        accept="image/jpeg,image/png,image/webp"
                        :disabled="formType !== 'tamu' || !hasJobVacancy"
                    >

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <label
                            for="flyer_camera_input"
                            class="flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-navy-800 bg-white text-navy-900 text-sm font-semibold hover:bg-navy-100 dark:border-[#5B9BD5] dark:bg-[#1B344D] dark:text-slate-100 dark:hover:bg-[#234361] transition-colors"
                        >
                            <x-icon name="camera" class="w-4 h-4 shrink-0" />
                            <span>Foto Flyer (Kamera)</span>
                            <input
                                id="flyer_camera_input"
                                type="file"
                                accept="image/*"
                                capture="environment"
                                @change="addFromInput($event)"
                                class="sr-only"
                            >
                        </label>

                        <label
                            for="flyer_gallery_input"
                            class="flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-white text-ink-900 text-sm font-semibold hover:bg-navy-100 dark:border-[#334559] dark:bg-[#16212E] dark:text-slate-200 dark:hover:bg-[#1E2C3C] transition-colors"
                        >
                            <x-icon name="photo" class="w-4 h-4 shrink-0" />
                            <span>Pilih Flyer (Galeri)</span>
                            <input
                                id="flyer_gallery_input"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                @change="addFromInput($event)"
                                class="sr-only"
                            >
                        </label>
                    </div>

                    <p class="text-xs text-ink-600 dark:text-slate-400 font-mono">
                        @if ($isEdit && $existingFlyerCount > 0)
                            Flyer tersimpan: {{ $existingFlyerCount }} &middot;
                        @endif
                        Antrean flyer baru: <span x-text="files.length"></span>/5 &middot; Sisa kuota: <span x-text="remainingSlots"></span> flyer
                    </p>

                    <p x-show="errorMessage" x-cloak role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300 font-medium" x-text="errorMessage"></p>

                    @error('vacancy_flyers')
                        <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                    @error('vacancy_flyers.*')
                        <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                    @enderror

                    <div x-show="previews.length > 0" x-cloak class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                        <template x-for="(item, idx) in previews" :key="item.url">
                            <div class="relative rounded-[8px] border border-paper-border overflow-hidden bg-white dark:border-[#334559] dark:bg-[#16212E]">
                                <img
                                    :src="item.url"
                                    :alt="'Pratinjau flyer ' + item.name"
                                    width="300"
                                    height="225"
                                    class="w-full aspect-4/3 object-cover"
                                >
                                <div class="p-2 text-[11px] leading-tight">
                                    <p class="font-medium text-ink-900 dark:text-slate-200 truncate" x-text="item.name"></p>
                                    <p class="font-mono text-ink-500 dark:text-slate-400 mt-0.5" x-text="item.sizeLabel"></p>
                                </div>
                                <button
                                    type="button"
                                    @click="removeAt(idx)"
                                    :aria-label="'Hapus flyer ' + item.name + ' dari antrean'"
                                    class="absolute top-1.5 right-1.5 inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-950/75 text-white hover:bg-rose-700"
                                >
                                    <x-icon name="x" class="w-4 h-4" />
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- B. Repeater Lowongan Kerja Manual (Opsional jika sudah melampirkan flyer) --}}
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-ink-900 dark:text-slate-100">
                                Daftar Posisi Manual (<span class="font-mono" x-text="vacancies.length"></span>/20)
                            </h3>
                            <p class="text-xs text-ink-600 dark:text-slate-400">
                                Opsional jika sudah melampirkan foto flyer di atas.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="addVacancy()"
                            :disabled="vacancies.length >= 20"
                            class="inline-flex items-center gap-1.5 min-h-[40px] px-3 rounded-[6px] border border-navy-800 text-navy-800 text-xs sm:text-sm font-semibold hover:bg-navy-100 disabled:opacity-50 dark:border-[#5B9BD5] dark:text-[#8BBCE8] dark:hover:bg-[#1E354D]"
                        >
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Tambah Posisi Manual</span>
                        </button>
                    </div>

                    <p x-show="vacancies.length === 0" class="rounded-[8px] border border-dashed border-paper-border bg-paper-subtle px-3.5 py-3 text-xs text-ink-600 dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-400">
                        Belum ada posisi yang diketik manual. Anda dapat langsung menyimpan jika sudah melampirkan foto flyer lowongan, atau klik "Tambah Posisi Manual" bila ingin mencatat per posisi.
                    </p>

                    <template x-for="(row, index) in vacancies" :key="index">
                        <div class="rounded-[8px] border border-paper-border bg-paper-subtle p-4 space-y-3 dark:border-[#334559] dark:bg-[#0F1720]">
                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-paper-border dark:border-[#273647]">
                                <p class="text-xs font-mono font-semibold text-ink-600 dark:text-slate-300">
                                    Posisi #<span x-text="index + 1"></span>
                                </p>
                                <button
                                    type="button"
                                    @click="removeVacancy(index)"
                                    class="inline-flex items-center gap-1 min-h-[36px] px-2.5 rounded-[6px] text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-950/60"
                                >
                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                    <span>Hapus Baris</span>
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-8">
                                    <label :for="'vac_pos_' + index" class="block text-xs font-semibold text-ink-800 dark:text-slate-200 mb-1">
                                        Nama Posisi <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        :id="'vac_pos_' + index"
                                        type="text"
                                        :name="'vacancies[' + index + '][position]'"
                                        x-model="row.position"
                                        maxlength="150"
                                        :disabled="formType !== 'tamu' || !hasJobVacancy"
                                        placeholder="Contoh: Welder 3G/4G"
                                        class="kanda-input"
                                    >
                                </div>

                                <div class="sm:col-span-4">
                                    <label :for="'vac_quota_' + index" class="block text-xs font-semibold text-ink-800 dark:text-slate-200 mb-1">
                                        Kuota (Orang) <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        :id="'vac_quota_' + index"
                                        type="number"
                                        min="1"
                                        max="9999"
                                        :name="'vacancies[' + index + '][quota]'"
                                        x-model="row.quota"
                                        :disabled="formType !== 'tamu' || !hasJobVacancy"
                                        class="kanda-input font-mono"
                                    >
                                </div>

                                <div class="sm:col-span-12">
                                    <label :for="'vac_qual_' + index" class="block text-xs font-semibold text-ink-800 dark:text-slate-200 mb-1">
                                        Kualifikasi <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
                                    </label>
                                    <textarea
                                        :id="'vac_qual_' + index"
                                        rows="2"
                                        :name="'vacancies[' + index + '][qualifications]'"
                                        x-model="row.qualifications"
                                        :disabled="formType !== 'tamu' || !hasJobVacancy"
                                        placeholder="Syarat kejuruan, sertifikat kompetensi, usia, atau pengalaman"
                                        class="kanda-input py-2"
                                    ></textarea>
                                </div>

                                <div class="sm:col-span-7">
                                    <label :for="'vac_loc_' + index" class="block text-xs font-semibold text-ink-800 dark:text-slate-200 mb-1">
                                        Lokasi Penempatan <span class="font-normal text-ink-500 dark:text-slate-400">(opsional)</span>
                                    </label>
                                    <input
                                        :id="'vac_loc_' + index"
                                        type="text"
                                        maxlength="150"
                                        :name="'vacancies[' + index + '][work_location]'"
                                        x-model="row.work_location"
                                        :disabled="formType !== 'tamu' || !hasJobVacancy"
                                        placeholder="Kota atau kawasan industri"
                                        class="kanda-input"
                                    >
                                </div>

                                <div class="sm:col-span-5">
                                    <label :for="'vac_deadline_' + index" class="block text-xs font-semibold text-ink-800 dark:text-slate-200 mb-1">
                                        Batas Lamaran <span class="font-normal text-ink-500 dark:text-slate-400">(opsional)</span>
                                    </label>
                                    <input
                                        :id="'vac_deadline_' + index"
                                        type="date"
                                        :name="'vacancies[' + index + '][deadline]'"
                                        x-model="row.deadline"
                                        :disabled="formType !== 'tamu' || !hasJobVacancy"
                                        class="kanda-input font-mono text-sm"
                                    >
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </section>

    {{-- Bagian 2C: Form Dinamis Kategori KEGIATAN LAINNYA --}}
    <section
        x-show="formType === 'lainnya'"
        x-cloak
        class="kanda-card p-5 sm:p-6 space-y-4"
        aria-label="Detail Kegiatan Lainnya"
    >
        <div>
            <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">2. Uraian &amp; Hasil Kegiatan</h2>
            <p class="mt-0.5 text-xs sm:text-sm text-ink-600 dark:text-slate-300">
                Catat ringkasan pelaksanaan kegiatan harian beserta hasil yang dicapai.
            </p>
        </div>

        <div>
            <label for="other_description" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                Uraian Kegiatan <span class="text-rose-700 dark:text-rose-400" aria-hidden="true">*</span>
            </label>
            <textarea
                id="other_description"
                name="other[description]"
                rows="5"
                :disabled="formType !== 'lainnya'"
                placeholder="Jelaskan kegiatan yang dilaksanakan"
                class="kanda-input py-2.5 @error('other.description') border-rose-500 @enderror"
            >{{ old('other.description', $isEdit ? $agenda->otherActivity?->description : '') }}</textarea>
            @error('other.description')
                <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="other_result" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                Hasil / Catatan Kegiatan <span class="font-normal text-ink-500 dark:text-slate-400">(opsional)</span>
            </label>
            <textarea
                id="other_result"
                name="other[result]"
                rows="3"
                :disabled="formType !== 'lainnya'"
                placeholder="Output atau tindak lanjut dari kegiatan ini"
                class="kanda-input py-2.5 @error('other.result') border-rose-500 @enderror"
            >{{ old('other.result', $isEdit ? $agenda->otherActivity?->result : '') }}</textarea>
            @error('other.result')
                <p role="alert" class="mt-1 text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
        </div>
    </section>

    {{-- Bagian 3: Dokumentasi Foto --}}
    <section
        class="kanda-card p-5 sm:p-6 space-y-4"
        x-data="photoQueue(10, 20, {{ $existingPhotoCount }})"
        aria-label="Dokumentasi Foto"
    >
        <div>
            <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">
                3. Dokumentasi Foto {{ $isEdit ? '(Tambah Foto Baru)' : '' }}
            </h2>
            <p class="mt-0.5 text-xs sm:text-sm text-ink-600 dark:text-slate-300">
                Watermark tanggal, jam WITA, nama pengunggah, dan judul kegiatan ditempel otomatis oleh server. Maksimal 10 MB per foto (JPG, PNG, WEBP).
            </p>
        </div>

        <input type="file" name="photos[]" x-ref="mergedInput" multiple class="hidden" accept="image/jpeg,image/png,image/webp">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label
                for="camera_photo_input"
                class="flex items-center justify-center gap-2.5 min-h-[48px] px-4 rounded-[6px] border border-navy-800 bg-navy-100/60 text-navy-900 text-sm font-semibold hover:bg-navy-100 dark:border-[#5B9BD5] dark:bg-[#1B344D] dark:text-slate-100 dark:hover:bg-[#234361] transition-colors"
            >
                <x-icon name="camera" class="w-5 h-5 shrink-0" />
                <span>Ambil Foto (Kamera)</span>
                <input
                    id="camera_photo_input"
                    type="file"
                    accept="image/*"
                    capture="environment"
                    @change="addFromInput($event)"
                    class="sr-only"
                >
            </label>

            <label
                for="gallery_photo_input"
                class="flex items-center justify-center gap-2.5 min-h-[48px] px-4 rounded-[6px] border border-paper-border bg-paper text-ink-800 text-sm font-semibold hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C] transition-colors"
            >
                <x-icon name="photo" class="w-5 h-5 shrink-0" />
                <span>Pilih dari Galeri</span>
                <input
                    id="gallery_photo_input"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    @change="addFromInput($event)"
                    class="sr-only"
                >
            </label>
        </div>

        <p class="text-xs text-ink-500 dark:text-slate-400 font-mono">
            Antrean unggah: <span x-text="files.length"></span>/10 &middot; Sisa kuota agenda: <span x-text="remainingSlots"></span> foto
        </p>

        <p x-show="errorMessage" x-cloak role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300 font-medium" x-text="errorMessage"></p>

        @error('photos')
            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
        @enderror
        @error('photos.*')
            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
        @enderror

        <div x-show="previews.length > 0" x-cloak class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
            <template x-for="(item, idx) in previews" :key="item.url">
                <div class="relative rounded-[8px] border border-paper-border overflow-hidden bg-paper dark:border-[#334559] dark:bg-[#0F1720]">
                    <img
                        :src="item.url"
                        :alt="'Pratinjau foto ' + item.name"
                        width="300"
                        height="225"
                        class="w-full aspect-4/3 object-cover"
                    >
                    <div class="p-2 text-[11px] leading-tight">
                        <p class="font-medium text-ink-800 dark:text-slate-200 truncate" x-text="item.name"></p>
                        <p class="font-mono text-ink-500 dark:text-slate-400 mt-0.5" x-text="item.sizeLabel"></p>
                    </div>
                    <button
                        type="button"
                        @click="removeAt(idx)"
                        :aria-label="'Hapus foto ' + item.name + ' dari antrean'"
                        class="absolute top-1.5 right-1.5 inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-950/75 text-white hover:bg-rose-700"
                    >
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                </div>
            </template>
        </div>
    </section>

    {{-- Bagian 4: Lampiran Dokumen --}}
    <section
        class="kanda-card p-5 sm:p-6 space-y-4"
        x-data="documentQueue(5, 10, {{ $existingDocumentCount }})"
        aria-label="Lampiran Dokumen"
    >
        <div>
            <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">
                4. Lampiran Dokumen {{ $isEdit ? '(Tambah Dokumen Baru)' : '' }}
            </h2>
            <p class="mt-0.5 text-xs sm:text-sm text-ink-600 dark:text-slate-300">
                Lampirkan surat undangan, daftar hadir, notulensi, atau berkas lowongan (PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, CSV, TXT). Maksimal 10 MB per file.
            </p>
        </div>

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
                for="agenda_documents_input"
                class="flex sm:inline-flex items-center justify-center gap-2.5 min-h-[48px] px-5 rounded-[6px] border border-paper-border bg-paper-subtle text-ink-900 text-sm font-semibold hover:bg-navy-100 dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C] transition-colors"
            >
                <x-icon name="paperclip" class="w-5 h-5 shrink-0" />
                <span>Pilih Dokumen Lampiran</span>
                <input
                    id="agenda_documents_input"
                    type="file"
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt"
                    multiple
                    @change="addFromInput($event)"
                    class="sr-only"
                >
            </label>
        </div>

        <p class="text-xs text-ink-500 dark:text-slate-400 font-mono">
            Antrean unggah: <span x-text="files.length"></span>/5 &middot; Sisa kuota agenda: <span x-text="remainingSlots"></span> dokumen
        </p>

        <p x-show="errorMessage" x-cloak role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300 font-medium" x-text="errorMessage"></p>

        @error('documents')
            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
        @enderror
        @error('documents.*')
            <p role="alert" class="text-xs sm:text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
        @enderror

        <ul x-show="items.length > 0" x-cloak class="space-y-2 pt-1">
            <template x-for="(doc, idx) in items" :key="doc.key">
                <li class="flex items-center justify-between gap-3 rounded-[8px] border border-paper-border bg-paper-subtle px-3.5 py-2.5 dark:border-[#334559] dark:bg-[#0F1720]">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="inline-flex shrink-0 items-center justify-center rounded-[5px] border border-navy-800/20 bg-navy-100 px-2 py-1 font-mono text-[11px] font-bold text-navy-900 dark:border-[#5B9BD5]/40 dark:bg-[#1E354D] dark:text-[#B9D8F5]" x-text="doc.ext"></span>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-ink-900 dark:text-slate-100 truncate" x-text="doc.name"></p>
                            <p class="font-mono text-xs text-ink-500 dark:text-slate-400" x-text="doc.sizeLabel"></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="removeAt(idx)"
                        :aria-label="'Hapus dokumen ' + doc.name + ' dari antrean'"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[6px] text-ink-600 hover:bg-rose-50 hover:text-rose-700 dark:text-slate-300 dark:hover:bg-rose-950/60 dark:hover:text-rose-300"
                    >
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                </li>
            </template>
        </ul>
    </section>

    {{-- Tombol Aksi Submit --}}
    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-2">
        <a
            href="{{ $isEdit ? route('agendas.show', $agenda) : route('dashboard') }}"
            class="inline-flex items-center justify-center min-h-[46px] px-5 rounded-[6px] border border-paper-border bg-white text-sm font-semibold text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#16212E] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
        >
            Batal
        </a>

        <button
            type="submit"
            :disabled="submitting"
            class="inline-flex items-center justify-center gap-2 min-h-[46px] px-6 rounded-[6px] bg-accent-600 text-white text-sm font-semibold hover:bg-accent-700 active:bg-accent-700 disabled:opacity-60 transition-colors"
        >
            <x-icon name="check" class="w-4 h-4" x-show="!submitting" />
            <span x-show="!submitting">{{ $isEdit ? 'Simpan Perubahan Agenda' : 'Simpan Agenda' }}</span>
            <span x-show="submitting" x-cloak>Menyimpan &amp; memproses lampiran...</span>
        </button>
    </div>
</form>
