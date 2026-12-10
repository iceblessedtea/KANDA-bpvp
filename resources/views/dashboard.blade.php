@extends('layouts.app')

@section('title', 'Kalender Agenda')

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $baseQuery = array_filter([
            'q' => $search !== '' ? $search : null,
            'category_id' => $categoryId,
            'user_id' => $filterUserId,
        ], fn ($v) => $v !== null);
    @endphp

    <div
        class="space-y-5"
        x-data="{ filtersOpen: {{ $hasActiveFilters ? 'true' : 'false' }} }"
    >
        {{-- Page Header & Scope Indicator --}}
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl sm:text-[26px] font-bold tracking-tight text-ink-900 dark:text-slate-100">
                    Kalender Agenda
                </h1>
                <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                    @if ($isAdmin)
                        @if ($selectedFilterUser)
                            Menampilkan catatan agenda oleh <strong class="font-semibold text-ink-900 dark:text-slate-100">{{ $selectedFilterUser->name }}</strong>.
                        @else
                            Menampilkan catatan agenda seluruh pegawai BPVP Kendari.
                        @endif
                    @else
                        Menampilkan catatan agenda yang Anda input sendiri.
                    @endif
                </p>
            </div>

            <a
                href="{{ route('agendas.create') }}"
                class="hidden lg:inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] bg-accent-600 text-white text-sm font-semibold hover:bg-accent-700 active:bg-accent-700 transition-colors"
            >
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Agenda</span>
            </a>
        </div>

        @if ($invalidDateNotice)
            <div role="alert" class="rounded-[8px] border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-100">
                {{ $invalidDateNotice }}
            </div>
        @endif

        {{-- Main Two-Column Calendar + Daily Logbook Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left Column: Interactive Monthly Calendar --}}
            <section class="lg:col-span-5 kanda-card kanda-card-ruled p-4 sm:p-5 space-y-4" aria-label="Kalender bulanan agenda">
                {{-- Month Header --}}
                <div class="flex items-center justify-between gap-2">
                    <a
                        href="{{ route('dashboard', array_merge($baseQuery, ['date' => $dateString, 'month' => $prevMonthString])) }}"
                        aria-label="Bulan sebelumnya"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[6px] border border-paper-border bg-paper text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                    >
                        <x-icon name="chevron-left" class="w-4 h-4" />
                    </a>

                    <div class="text-center min-w-0">
                        <h2 class="text-base sm:text-lg font-bold text-ink-900 dark:text-slate-100 capitalize truncate">
                            {{ $calendarMonth->locale('id')->translatedFormat('F Y') }}
                        </h2>
                        <p class="font-mono text-xs text-ink-500 dark:text-slate-400">
                            {{ $totalInMonth }} agenda bulan ini
                        </p>
                    </div>

                    <a
                        href="{{ route('dashboard', array_merge($baseQuery, ['date' => $dateString, 'month' => $nextMonthString])) }}"
                        aria-label="Bulan berikutnya"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[6px] border border-paper-border bg-paper text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                    >
                        <x-icon name="chevron-right" class="w-4 h-4" />
                    </a>
                </div>

                {{-- Weekday Labels --}}
                <div class="grid grid-cols-7 gap-1 text-center" aria-hidden="true">
                    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                        <div class="py-1 text-[11px] font-semibold text-ink-500 dark:text-slate-400">
                            {{ $weekday }}
                        </div>
                    @endforeach
                </div>

                {{-- Calendar Day Grid --}}
                <div class="grid grid-cols-7 gap-1" role="grid" aria-label="Tanggal dalam bulan {{ $calendarMonth->locale('id')->translatedFormat('F Y') }}">
                    @foreach ($calendarDays as $day)
                        @php
                            $dayUrl = route('dashboard', array_merge($baseQuery, [
                                'date' => $day['date'],
                                'month' => $day['month'],
                            ]));
                        @endphp
                        <a
                            href="{{ $dayUrl }}"
                            aria-label="{{ $day['label'] }}, {{ $day['count'] }} agenda"
                            @if ($day['is_selected']) aria-current="date" @endif
                            @class([
                                'relative flex flex-col items-center justify-center min-h-[48px] sm:min-h-[52px] rounded-[8px] border text-center transition-colors',
                                'bg-navy-800 text-white border-navy-800 font-bold dark:bg-[#1E4D76] dark:border-[#5B9BD5]' => $day['is_selected'],
                                'bg-paper border-accent-600 text-ink-900 font-bold ring-1 ring-accent-600 hover:bg-paper-subtle dark:bg-[#0F1720] dark:border-[#E0863B] dark:ring-[#E0863B] dark:text-white' => ! $day['is_selected'] && $day['is_today'],
                                'bg-white border-paper-border/70 text-ink-900 hover:bg-paper-subtle dark:bg-[#16212E] dark:border-[#273647] dark:text-slate-100 dark:hover:bg-[#1E2C3C]' => ! $day['is_selected'] && ! $day['is_today'] && $day['in_month'],
                                'bg-paper/60 border-transparent text-ink-500/70 hover:bg-paper-subtle hover:text-ink-800 dark:bg-[#0F1720]/50 dark:text-slate-500 dark:hover:bg-[#1E2C3C] dark:hover:text-slate-300' => ! $day['is_selected'] && ! $day['is_today'] && ! $day['in_month'],
                            ])
                        >
                            <span class="font-mono text-xs sm:text-sm leading-none">{{ $day['day'] }}</span>

                            @if ($day['count'] > 0)
                                <span
                                    @class([
                                        'mt-1 inline-flex items-center justify-center min-w-[18px] h-[16px] px-1 rounded-full font-mono text-[10px] font-semibold leading-none',
                                        'bg-accent-600 text-white dark:bg-[#E0863B] dark:text-slate-950' => $day['is_selected'],
                                        'bg-navy-100 text-navy-900 dark:bg-[#1E354D] dark:text-[#B9D8F5]' => ! $day['is_selected'] && $day['in_month'],
                                        'bg-paper-subtle text-ink-600 dark:bg-[#1E2C3C] dark:text-slate-400' => ! $day['is_selected'] && ! $day['in_month'],
                                    ])
                                >
                                    {{ $day['count'] }}
                                </span>
                            @else
                                <span class="mt-1 h-[16px]" aria-hidden="true"></span>
                            @endif
                        </a>
                    @endforeach
                </div>

                {{-- Calendar Footer Controls: Jump to Date + Legend --}}
                <div class="pt-3 border-t border-paper-border dark:border-[#273647] space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-ink-600 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-block h-2.5 w-2.5 rounded-xs bg-navy-800 dark:bg-[#1E4D76]" aria-hidden="true"></span>
                                <span>Dipilih</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-block h-2.5 w-2.5 rounded-xs border border-accent-600 dark:border-[#E0863B]" aria-hidden="true"></span>
                                <span>Hari ini</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-flex items-center justify-center h-3.5 px-1 rounded-full bg-navy-100 text-navy-900 font-mono text-[9px] font-bold dark:bg-[#1E354D] dark:text-[#B9D8F5]" aria-hidden="true">2</span>
                                <span>Jumlah agenda</span>
                            </span>
                        </div>

                        <a
                            href="{{ route('dashboard', array_merge($baseQuery, ['date' => $todayString, 'month' => $todayMonthString])) }}"
                            class="inline-flex items-center justify-center min-h-[34px] px-2.5 rounded-[6px] border border-paper-border bg-paper text-xs font-semibold text-navy-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-[#8BBCE8] dark:hover:bg-[#1E2C3C]"
                        >
                            Ke Hari Ini
                        </a>
                    </div>

                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                        @if ($search !== '')
                            <input type="hidden" name="q" value="{{ $search }}">
                        @endif
                        @if ($categoryId)
                            <input type="hidden" name="category_id" value="{{ $categoryId }}">
                        @endif
                        @if ($filterUserId)
                            <input type="hidden" name="user_id" value="{{ $filterUserId }}">
                        @endif

                        <label for="date-picker" class="text-xs font-medium text-ink-600 dark:text-slate-300 shrink-0">
                            Lompat ke tanggal:
                        </label>
                        <input
                            id="date-picker"
                            type="date"
                            name="date"
                            value="{{ $dateString }}"
                            onchange="this.form.submit()"
                            class="kanda-input font-mono text-xs sm:text-sm min-h-[40px] py-1.5"
                        >
                    </form>
                </div>
            </section>

            {{-- Right Column: Selected Date Agenda List + Filters --}}
            <div class="lg:col-span-7 space-y-4">
                {{-- Selected Date Header & Filter Panel --}}
                <section class="kanda-card p-4 space-y-3.5" aria-label="Detail tanggal terpilih dan filter">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-ink-900 dark:text-slate-100">
                                {{ $selectedDate->locale('id')->translatedFormat('l, d F Y') }}
                            </h2>
                            <p class="text-xs text-ink-600 dark:text-slate-400 mt-0.5">
                                @if ($isToday)
                                    <span class="font-semibold text-accent-700 dark:text-[#E0863B]">Hari Ini (WITA)</span> &middot;
                                @endif
                                <span class="font-mono">{{ $totalOnDate }}</span> agenda tercatat pada tanggal ini
                            </p>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <a
                                href="{{ route('dashboard', array_merge($baseQuery, ['date' => $prevDate])) }}"
                                class="inline-flex items-center justify-center gap-1 min-h-[40px] px-2.5 rounded-[6px] border border-paper-border bg-paper text-xs font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                            >
                                <x-icon name="chevron-left" class="w-3.5 h-3.5" />
                                <span>Kemarin</span>
                            </a>
                            <a
                                href="{{ route('dashboard', array_merge($baseQuery, ['date' => $nextDate])) }}"
                                class="inline-flex items-center justify-center gap-1 min-h-[40px] px-2.5 rounded-[6px] border border-paper-border bg-paper text-xs font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                            >
                                <span>Besok</span>
                                <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                            </a>
                            <button
                                type="button"
                                @click="filtersOpen = !filtersOpen"
                                :aria-expanded="filtersOpen.toString()"
                                aria-controls="dashboard-filter-panel"
                                class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3 rounded-[6px] border border-paper-border bg-paper text-xs font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                            >
                                <x-icon name="filter" class="w-3.5 h-3.5" />
                                <span>Filter</span>
                                @if ($hasActiveFilters)
                                    <span class="inline-flex h-2 w-2 rounded-full bg-accent-600 dark:bg-[#E0863B]" aria-label="Filter aktif"></span>
                                @endif
                            </button>
                        </div>
                    </div>

                    {{-- Real Per-Category Counters on Selected Date --}}
                    <div class="pt-3 border-t border-paper-border dark:border-[#273647] flex flex-wrap items-center gap-1.5">
                        <a
                            href="{{ route('dashboard', array_filter(['date' => $dateString, 'month' => $monthString, 'q' => $search, 'user_id' => $filterUserId])) }}"
                            @class([
                                'inline-flex items-center gap-1.5 min-h-[34px] px-2.5 rounded-full border text-xs font-semibold transition-colors',
                                'bg-navy-800 text-white border-navy-800 dark:bg-[#1E4D76] dark:border-[#1E4D76]' => ! $categoryId,
                                'bg-paper text-ink-700 border-paper-border hover:bg-paper-subtle dark:bg-[#0F1720] dark:text-slate-300 dark:border-[#334559]' => (bool) $categoryId,
                            ])
                        >
                            <span>Semua</span>
                            <span class="font-mono">{{ $totalOnDate }}</span>
                        </a>

                        @foreach ($summaryCategories as $cat)
                            @php
                                $catTotal = (int) ($summaryCounts[$cat->id] ?? 0);
                                $isSelectedCat = $categoryId === $cat->id;
                            @endphp
                            <a
                                href="{{ route('dashboard', array_filter(['date' => $dateString, 'month' => $monthString, 'q' => $search, 'category_id' => $isSelectedCat ? null : $cat->id, 'user_id' => $filterUserId])) }}"
                                @class([
                                    'inline-flex items-center gap-1.5 min-h-[34px] px-2.5 rounded-full border text-xs font-semibold transition-colors',
                                    $cat->badgeClasses() . ' ring-2 ring-navy-800 dark:ring-[#5B9BD5]' => $isSelectedCat,
                                    $cat->badgeClasses() . ' opacity-90 hover:opacity-100' => ! $isSelectedCat,
                                ])
                            >
                                <span>{{ $cat->name }}</span>
                                <span class="font-mono">{{ $catTotal }}</span>
                            </a>
                        @endforeach
                    </div>

                    {{-- Collapsible Search, Category & Admin Staff Filter --}}
                    <form
                        id="dashboard-filter-panel"
                        method="GET"
                        action="{{ route('dashboard') }}"
                        x-show="filtersOpen"
                        x-cloak
                        class="pt-3 border-t border-paper-border dark:border-[#273647] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end"
                    >
                        <input type="hidden" name="date" value="{{ $dateString }}">
                        <input type="hidden" name="month" value="{{ $monthString }}">

                        <div class="{{ $isAdmin ? 'sm:col-span-5' : 'sm:col-span-6' }}">
                            <label for="filter-q" class="block text-xs font-semibold text-ink-600 dark:text-slate-300 mb-1">
                                Cari Judul, Lokasi, atau Perusahaan
                            </label>
                            <div class="relative">
                                <input
                                    id="filter-q"
                                    type="search"
                                    name="q"
                                    value="{{ $search }}"
                                    placeholder="Ketik kata kunci..."
                                    class="kanda-input pl-9"
                                >
                                <x-icon name="search" class="w-4 h-4 text-ink-500 dark:text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            </div>
                        </div>

                        <div class="{{ $isAdmin ? 'sm:col-span-3' : 'sm:col-span-4' }}">
                            <label for="filter-category" class="block text-xs font-semibold text-ink-600 dark:text-slate-300 mb-1">
                                Kategori
                            </label>
                            <select id="filter-category" name="category_id" class="kanda-input">
                                <option value="">Semua kategori</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($isAdmin)
                            <div class="sm:col-span-4">
                                <label for="filter-user" class="block text-xs font-semibold text-ink-600 dark:text-slate-300 mb-1">
                                    Pegawai
                                </label>
                                <select id="filter-user" name="user_id" class="kanda-input">
                                    <option value="">Semua pegawai</option>
                                    @foreach ($users as $pegawai)
                                        <option value="{{ $pegawai->id }}" @selected($filterUserId === $pegawai->id)>
                                            {{ $pegawai->name }}@unless($pegawai->is_active) (Nonaktif)@endunless
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="sm:col-span-12 flex items-center justify-end gap-2">
                            @if ($hasActiveFilters)
                                <a
                                    href="{{ route('dashboard', ['date' => $dateString, 'month' => $monthString]) }}"
                                    class="inline-flex items-center justify-center min-h-[40px] px-3.5 rounded-[6px] border border-paper-border text-xs font-semibold text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:text-slate-300 dark:hover:bg-[#1E2C3C]"
                                >
                                    Reset Filter
                                </a>
                            @endif
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center min-h-[40px] px-4 rounded-[6px] bg-navy-800 text-white text-xs sm:text-sm font-semibold hover:bg-navy-900 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E]"
                            >
                                Terapkan Filter
                            </button>
                        </div>
                    </form>
                </section>

                {{-- Chronological Agenda List for Selected Date --}}
                @if ($agendas->isEmpty())
                    <section class="kanda-card p-7 sm:p-9 text-center">
                        <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-[10px] bg-paper-subtle text-ink-600 dark:bg-[#1E2C3C] dark:text-slate-300">
                            <x-icon name="calendar" class="w-6 h-6" />
                        </div>
                        @if ($hasActiveFilters)
                            <h3 class="mt-3.5 text-base font-bold text-ink-900 dark:text-slate-100">
                                Tidak ada agenda yang sesuai filter
                            </h3>
                            <p class="mt-1.5 text-sm text-ink-600 dark:text-slate-300 max-w-md mx-auto">
                                Tidak ditemukan kegiatan pada {{ $selectedDate->locale('id')->translatedFormat('d F Y') }} dengan kriteria filter aktif.
                            </p>
                            <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                                <a
                                    href="{{ route('dashboard', ['date' => $dateString, 'month' => $monthString]) }}"
                                    class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-paper text-sm font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200"
                                >
                                    Reset Filter
                                </a>
                                <a
                                    href="{{ route('agendas.create') }}"
                                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] bg-accent-600 text-white text-sm font-semibold hover:bg-accent-700"
                                >
                                    <x-icon name="plus" class="w-4 h-4" />
                                    <span>Tambah Agenda</span>
                                </a>
                            </div>
                        @else
                            <h3 class="mt-3.5 text-base font-bold text-ink-900 dark:text-slate-100">
                                Belum ada agenda pada tanggal ini
                            </h3>
                            <p class="mt-1.5 text-sm text-ink-600 dark:text-slate-300 max-w-md mx-auto">
                                @if ($isAdmin)
                                    Belum ada pegawai yang mencatat agenda pada {{ $selectedDate->locale('id')->translatedFormat('d F Y') }}. Pilih tanggal bertanda angka pada kalender atau tambah agenda baru.
                                @else
                                    Anda belum mencatat kegiatan pada {{ $selectedDate->locale('id')->translatedFormat('d F Y') }}. Pilih tanggal lain pada kalender atau catat agenda baru.
                                @endif
                            </p>
                            <div class="mt-5">
                                <a
                                    href="{{ route('agendas.create') }}"
                                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[6px] bg-accent-600 text-white text-sm font-semibold hover:bg-accent-700"
                                >
                                    <x-icon name="plus" class="w-4 h-4" />
                                    <span>Tambah Agenda</span>
                                </a>
                            </div>
                        @endif
                    </section>
                @else
                    <section aria-label="Daftar agenda tanggal {{ $selectedDate->locale('id')->translatedFormat('d F Y') }}" class="space-y-3">
                        @foreach ($agendas as $agenda)
                            <article class="kanda-card hover:border-navy-700/50 dark:hover:border-[#4D6580] transition-colors">
                                <a
                                    href="{{ route('agendas.show', $agenda) }}"
                                    class="block p-4 sm:p-5 focus-visible:rounded-[10px]"
                                >
                                    <div class="flex flex-col sm:flex-row sm:items-start gap-3 sm:gap-4">
                                        {{-- Left Monospace WITA Time Rail --}}
                                        <div class="flex sm:flex-col sm:w-28 shrink-0 items-center sm:items-start justify-between gap-2 sm:border-r sm:border-paper-border dark:sm:border-[#273647] sm:pr-3.5">
                                            <div>
                                                <p class="font-mono text-base font-semibold text-navy-800 dark:text-[#8BBCE8] leading-tight">
                                                    {{ $agenda->started_at->timezone('Asia/Makassar')->format('H:i') }}
                                                    <span class="text-xs font-normal text-ink-500 dark:text-slate-400">WITA</span>
                                                </p>
                                                @if ($agenda->ended_at)
                                                    <p class="font-mono text-xs text-ink-500 dark:text-slate-400 mt-0.5">
                                                        s.d. {{ $agenda->ended_at->timezone('Asia/Makassar')->format('H:i') }}
                                                    </p>
                                                @endif
                                            </div>

                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold {{ $agenda->category?->badgeClasses() }}">
                                                {{ $agenda->category?->name ?? 'Tanpa Kategori' }}
                                            </span>
                                            @if ($agenda->is_ai_draft)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[5px] bg-amber-100 text-amber-900 border border-amber-300 text-xs font-semibold dark:bg-amber-950/70 dark:text-amber-200 dark:border-amber-800">
                                                    <x-icon name="sparkles" class="w-3 h-3" />
                                                    <span>Draf AI</span>
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Core Agenda Details --}}
                                        <div class="flex-1 min-w-0 space-y-2">
                                            <h3 class="text-base font-bold text-ink-900 dark:text-slate-100 leading-snug break-words">
                                                {{ $agenda->title }}
                                            </h3>

                                            @if ($agenda->guestVisit)
                                                <p class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-800 dark:text-slate-200">
                                                    <x-icon name="building" class="w-4 h-4 shrink-0 text-ink-500 dark:text-slate-400" />
                                                    <span class="truncate">{{ $agenda->guestVisit->company_name }}</span>
                                                </p>
                                            @endif

                                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs sm:text-[13px] text-ink-600 dark:text-slate-300">
                                                <span class="inline-flex items-center gap-1.5 min-w-0">
                                                    <x-icon name="map-pin" class="w-4 h-4 shrink-0 text-ink-500 dark:text-slate-400" />
                                                    <span class="truncate">{{ $agenda->location }}</span>
                                                </span>

                                                <span class="inline-flex items-center gap-1.5">
                                                    <x-icon name="user" class="w-4 h-4 shrink-0 text-ink-500 dark:text-slate-400" />
                                                    <span>{{ $agenda->user?->name }}</span>
                                                </span>

                                                <span class="inline-flex items-center gap-1.5 font-mono">
                                                    <x-icon name="photo" class="w-4 h-4 shrink-0 text-ink-500 dark:text-slate-400" />
                                                    <span>{{ $agenda->photos_count }} foto</span>
                                                </span>

                                                @if ($agenda->guestVisit?->has_job_vacancy)
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[5px] bg-accent-100 text-accent-700 border border-amber-300/70 font-semibold dark:bg-amber-950/70 dark:text-amber-200 dark:border-amber-800/70">
                                                        <x-icon name="briefcase" class="w-3.5 h-3.5 shrink-0" />
                                                        <span>Info Lowongan ({{ $agenda->job_vacancies_count }})</span>
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </section>

                    @if ($agendas->hasPages())
                        <nav class="pt-2" aria-label="Navigasi halaman agenda">
                            {{ $agendas->links() }}
                        </nav>
                    @endif
                @endif
            </div>
        </div>
    </div>

    {{-- Mobile Floating Action Button (FAB) --}}
    <a
        href="{{ route('agendas.create') }}"
        aria-label="Tambah Agenda Baru"
        class="lg:hidden fixed right-4 bottom-5 z-30 inline-flex items-center gap-2 min-h-[52px] px-4 rounded-full bg-accent-600 text-white text-sm font-semibold shadow-lg hover:bg-accent-700 active:bg-accent-700"
    >
        <x-icon name="plus" class="w-5 h-5" />
        <span>Tambah Agenda</span>
    </a>
@endsection
