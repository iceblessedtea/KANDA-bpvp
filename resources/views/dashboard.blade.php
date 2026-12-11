@extends('layouts.app')

@section('title', 'Kalender Agenda')
@section('full-canvas', true)

@php
    $baseParams = array_filter([
        'date' => $dateString,
        'month' => $monthString,
        'q' => $search !== '' ? $search : null,
        'category_id' => $categoryId,
        'user_id' => $filterUserId,
    ], fn ($v) => $v !== null && $v !== '');

    $viewUrl = fn (string $mode): string => route('dashboard', array_merge($baseParams, ['view' => $mode]));
    $navUrl = fn (string $targetDate, ?string $targetMonth = null): string => route('dashboard', array_filter([
        'view' => $viewMode,
        'date' => $targetDate,
        'month' => $targetMonth ?? substr($targetDate, 0, 7),
        'q' => $search !== '' ? $search : null,
        'category_id' => $categoryId,
        'user_id' => $filterUserId,
    ], fn ($v) => $v !== null && $v !== ''));

    $eventBlockClasses = fn (?string $formType, ?string $color): string => match (true) {
        $formType === 'rapat' || $color === 'blue' => 'bg-lime-pulse text-plum-950 hover:brightness-95',
        $formType === 'tamu' || $color === 'amber' => 'bg-lavender-500 text-white hover:bg-lavender-600 dark:bg-[#5B5A96] dark:hover:bg-[#6A69AB]',
        default => 'bg-[#D8F3E6] text-[#144734] hover:bg-[#C6ECDA] dark:bg-[#23473C] dark:text-[#C5F3DF]',
    };

    $headerTitle = match ($viewMode) {
        'weekly' => $weekStart->copy()->locale('id')->translatedFormat('d M').' – '.$weekEnd->copy()->locale('id')->translatedFormat('d M Y'),
        'monthly' => $calendarMonth->copy()->locale('id')->translatedFormat('F Y'),
        default => $selectedDate->copy()->locale('id')->translatedFormat('d F Y'),
    };

    $nowWita = \Illuminate\Support\Carbon::now('Asia/Makassar');
@endphp

@section('topbar-center')
    <nav class="inline-flex items-center gap-1.5 rounded-full bg-white/15 p-1 dark:bg-white/8" aria-label="Mode tampilan kalender">
        <a
            href="{{ $viewUrl('daily') }}"
            @class([
                'px-4 py-1.5 rounded-full text-xs font-semibold transition-all',
                'bg-plum-900 text-white shadow-sm dark:bg-lime-pulse dark:text-plum-950' => $viewMode === 'daily',
                'text-white/90 hover:bg-white/15 dark:text-slate-200' => $viewMode !== 'daily',
            ])
        >
            Harian
        </a>
        <a
            href="{{ $viewUrl('weekly') }}"
            @class([
                'px-4 py-1.5 rounded-full text-xs font-semibold transition-all',
                'bg-plum-900 text-white shadow-sm dark:bg-lime-pulse dark:text-plum-950' => $viewMode === 'weekly',
                'text-white/90 hover:bg-white/15 dark:text-slate-200' => $viewMode !== 'weekly',
            ])
        >
            Mingguan
        </a>
        <a
            href="{{ $viewUrl('monthly') }}"
            @class([
                'px-4 py-1.5 rounded-full text-xs font-semibold transition-all',
                'bg-plum-900 text-white shadow-sm dark:bg-lime-pulse dark:text-plum-950' => $viewMode === 'monthly',
                'text-white/90 hover:bg-white/15 dark:text-slate-200' => $viewMode !== 'monthly',
            ])
        >
            Bulanan
        </a>
    </nav>
@endsection

@section('content')
    <div class="space-y-5">
        @if ($invalidDateNotice)
            <div class="rounded-2xl bg-white/95 px-4 py-3 text-sm text-amber-900 shadow-sm dark:bg-amber-950/90 dark:text-amber-100">
                {{ $invalidDateNotice }}
            </div>
        @endif

        {{-- Hero Summary Strip (TimeFrame style) --}}
        <section class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 pt-1">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                    Kalender Agenda
                </h1>
                <p class="mt-1 text-sm text-white/85 dark:text-slate-300">
                    @if ($selectedFilterUser)
                        Menampilkan agenda milik <strong class="font-semibold text-white">{{ $selectedFilterUser->name }}</strong>
                    @elseif (auth()->user()->isAdmin())
                        Ringkasan seluruh agenda harian pegawai BPVP Kendari
                    @else
                        Pencatatan kegiatan harian &amp; dokumentasi BPVP Kendari
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-4 sm:gap-6">
                <div class="text-white">
                    <p class="text-[11px] font-medium text-white/75">Agenda tanggal ini</p>
                    <p class="mt-0.5 flex items-baseline gap-1.5">
                        <span class="font-mono text-2xl sm:text-3xl font-bold leading-none">{{ $totalOnDate }}</span>
                        <span class="text-xs text-white/80">kegiatan</span>
                    </p>
                </div>

                <div class="text-white">
                    <p class="text-[11px] font-medium text-white/75">Bulan ini</p>
                    <p class="mt-0.5 flex items-baseline gap-1.5">
                        <span class="font-mono text-2xl sm:text-3xl font-bold leading-none">{{ $totalInMonth }}</span>
                        <span class="text-xs text-white/80">agenda</span>
                    </p>
                </div>

                <div class="hidden sm:flex items-center gap-2">
                    <a
                        href="{{ route('agendas.ai.create') }}"
                        class="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-full bg-lime-pulse text-xs font-bold text-plum-950 shadow-sm hover:brightness-95 transition-all"
                    >
                        <x-icon name="sparkles" class="w-4 h-4" />
                        <span>Buat dengan AI</span>
                    </a>
                    <a
                        href="{{ route('agendas.create') }}"
                        class="inline-flex items-center gap-1.5 min-h-[44px] px-5 rounded-full bg-plum-900 text-xs font-semibold text-white shadow-md hover:bg-plum-950 transition-all dark:bg-white dark:text-plum-950 dark:hover:bg-slate-100"
                    >
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Tambah Agenda</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- Mobile View Switcher --}}
        <div class="lg:hidden flex items-center justify-between gap-2">
            <nav class="inline-flex items-center gap-1 rounded-full bg-white/18 p-1 dark:bg-white/10" aria-label="Mode tampilan kalender">
                <a
                    href="{{ $viewUrl('daily') }}"
                    @class([
                        'px-3.5 py-1.5 rounded-full text-xs font-semibold',
                        'bg-plum-900 text-white dark:bg-lime-pulse dark:text-plum-950' => $viewMode === 'daily',
                        'text-white/90' => $viewMode !== 'daily',
                    ])
                >Harian</a>
                <a
                    href="{{ $viewUrl('weekly') }}"
                    @class([
                        'px-3.5 py-1.5 rounded-full text-xs font-semibold',
                        'bg-plum-900 text-white dark:bg-lime-pulse dark:text-plum-950' => $viewMode === 'weekly',
                        'text-white/90' => $viewMode !== 'weekly',
                    ])
                >Mingguan</a>
                <a
                    href="{{ $viewUrl('monthly') }}"
                    @class([
                        'px-3.5 py-1.5 rounded-full text-xs font-semibold',
                        'bg-plum-900 text-white dark:bg-lime-pulse dark:text-plum-950' => $viewMode === 'monthly',
                        'text-white/90' => $viewMode !== 'monthly',
                    ])
                >Bulanan</a>
            </nav>

            <a
                href="{{ route('agendas.ai.create') }}"
                class="sm:hidden inline-flex items-center gap-1.5 min-h-[38px] px-3.5 rounded-full bg-lime-pulse text-xs font-bold text-plum-950 shadow-xs"
            >
                <x-icon name="sparkles" class="w-3.5 h-3.5" />
                <span>AI</span>
            </a>
        </div>

        {{-- Main 2-Column TimeFrame Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-[296px_minmax(0,1fr)] gap-5 items-start">
            {{-- Left Column: Mini Calendar + White Floating Cards --}}
            <aside class="space-y-4">
                {{-- Mini Month Calendar (Translucent Lavender Glass) --}}
                <section class="tf-glass p-4 text-white" aria-label="Kalender mini bulanan">
                    <div class="flex items-center justify-between mb-3.5">
                        <h2 class="text-sm font-bold tracking-tight">
                            {{ $calendarMonth->copy()->locale('id')->translatedFormat('F Y') }}
                        </h2>
                        <div class="flex items-center gap-1.5">
                            <a
                                href="{{ route('dashboard', array_merge($baseParams, ['view' => $viewMode, 'month' => $prevMonthString])) }}"
                                aria-label="Bulan sebelumnya"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-white/15 hover:bg-white/30 transition-colors"
                            >
                                <x-icon name="chevron-left" class="w-3.5 h-3.5" />
                            </a>
                            <a
                                href="{{ route('dashboard', array_merge($baseParams, ['view' => $viewMode, 'month' => $nextMonthString])) }}"
                                aria-label="Bulan berikutnya"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-white/15 hover:bg-white/30 transition-colors"
                            >
                                <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-7 text-center text-[11px] font-medium text-white/75 mb-1.5">
                        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                    </div>

                    <div class="grid grid-cols-7 gap-y-1 text-center text-xs">
                        @foreach ($calendarDays as $cell)
                            <a
                                href="{{ $navUrl($cell['date'], $cell['month']) }}"
                                title="{{ $cell['label'] }}{{ $cell['count'] > 0 ? ' ('.$cell['count'].' agenda)' : '' }}"
                                @class([
                                    'relative mx-auto inline-flex h-8 w-8 items-center justify-center rounded-full transition-all',
                                    'bg-lime-pulse text-plum-950 font-bold shadow-sm' => $cell['is_selected'],
                                    'ring-1 ring-white/80 font-semibold text-white' => ! $cell['is_selected'] && $cell['is_today'],
                                    'bg-white/15 text-white font-medium hover:bg-white/25' => ! $cell['is_selected'] && ! $cell['is_today'] && $cell['in_month'] && $cell['count'] > 0,
                                    'text-white/90 hover:bg-white/15' => ! $cell['is_selected'] && ! $cell['is_today'] && $cell['in_month'] && $cell['count'] === 0,
                                    'text-white/40 hover:bg-white/10' => ! $cell['is_selected'] && ! $cell['in_month'],
                                ])
                            >
                                <span>{{ $cell['day'] }}</span>
                                @if ($cell['count'] > 0 && ! $cell['is_selected'])
                                    <span class="absolute bottom-1 h-1 w-1 rounded-full bg-lime-pulse" aria-hidden="true"></span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </section>

                {{-- Floating White Card 1: Kategori Agenda (Checklist style) --}}
                <section class="kanda-card p-5 space-y-3.5" aria-label="Filter kategori">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-ink-900 dark:text-slate-100">Kategori Agenda</h2>
                        @if ($categoryId)
                            <a
                                href="{{ route('dashboard', array_filter(array_merge($baseParams, ['view' => $viewMode, 'category_id' => null]), fn ($v) => $v !== null && $v !== '')) }}"
                                class="text-xs font-semibold text-accent-600 hover:underline dark:text-lime-pulse"
                            >
                                Semua
                            </a>
                        @endif
                    </div>

                    <ul class="space-y-2">
                        @foreach ($summaryCategories as $cat)
                            @php
                                $isCatActive = $categoryId === $cat->id;
                                $catCount = (int) ($summaryCounts[$cat->id] ?? 0);
                                $catUrl = route('dashboard', array_filter(array_merge($baseParams, [
                                    'view' => $viewMode,
                                    'category_id' => $isCatActive ? null : $cat->id,
                                ]), fn ($v) => $v !== null && $v !== ''));
                            @endphp
                            <li>
                                <a
                                    href="{{ $catUrl }}"
                                    @class([
                                        'flex items-center justify-between gap-2.5 rounded-xl px-2.5 py-2 text-sm transition-colors',
                                        'bg-paper-subtle font-semibold text-plum-900 dark:bg-white/10 dark:text-white' => $isCatActive,
                                        'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-white/5' => ! $isCatActive,
                                    ])
                                >
                                    <span class="inline-flex items-center gap-2.5 min-w-0">
                                        <span @class([
                                            'inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition-colors',
                                            'border-plum-900 bg-plum-900 text-white dark:border-lime-pulse dark:bg-lime-pulse dark:text-plum-950' => $isCatActive,
                                            'border-lavender-400 bg-transparent' => ! $isCatActive,
                                        ])>
                                            @if ($isCatActive)
                                                <x-icon name="check" class="w-3 h-3" />
                                            @endif
                                        </span>
                                        <span class="truncate">{{ $cat->name }}</span>
                                    </span>
                                    <span class="font-mono text-xs text-ink-500 dark:text-slate-400">{{ $catCount }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- Floating White Card 2: Pencarian & Filter Pegawai --}}
                <section class="kanda-card p-5 space-y-3" aria-label="Pencarian dan filter">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-ink-900 dark:text-slate-100">Cari &amp; Filter</h2>
                        @if ($hasActiveFilters)
                            <a
                                href="{{ route('dashboard', ['view' => $viewMode, 'date' => $dateString, 'month' => $monthString]) }}"
                                class="text-xs font-semibold text-accent-600 hover:underline dark:text-lime-pulse"
                            >
                                Reset
                            </a>
                        @endif
                    </div>

                    <form method="GET" action="{{ route('dashboard') }}" class="space-y-3">
                        <input type="hidden" name="view" value="{{ $viewMode }}">
                        <input type="hidden" name="date" value="{{ $dateString }}">
                        <input type="hidden" name="month" value="{{ $monthString }}">
                        @if ($categoryId)
                            <input type="hidden" name="category_id" value="{{ $categoryId }}">
                        @endif

                        <div class="relative">
                            <x-icon name="search" class="w-4 h-4 text-ink-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                type="search"
                                name="q"
                                value="{{ $search }}"
                                placeholder="Cari judul, lokasi, perusahaan..."
                                class="kanda-input !pl-9 !min-h-[40px] !text-sm"
                            >
                        </div>

                        @if (auth()->user()->isAdmin())
                            <div>
                                <label for="filter_user_id" class="block text-xs font-medium text-ink-500 dark:text-slate-400 mb-1">
                                    Pegawai
                                </label>
                                <select id="filter_user_id" name="user_id" class="kanda-input !min-h-[40px] !text-sm">
                                    <option value="">Semua pegawai</option>
                                    @foreach ($users as $emp)
                                        <option value="{{ $emp->id }}" @selected($filterUserId === $emp->id)>
                                            {{ $emp->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 min-h-[40px] rounded-full bg-plum-900 px-4 text-xs font-semibold text-white hover:bg-plum-950 transition-colors dark:bg-lime-pulse dark:text-plum-950"
                        >
                            <x-icon name="filter" class="w-3.5 h-3.5" />
                            <span>Terapkan Filter</span>
                        </button>
                    </form>
                </section>
            </aside>

            {{-- Right Main Schedule Container (TimeFrame glass cap + white rounded board) --}}
            <section class="tf-glass p-2 sm:p-2.5" aria-label="Jadwal agenda">
                {{-- Top Cap Header --}}
                <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 py-2.5 text-white">
                    <h2 class="text-sm sm:text-base font-bold tracking-tight">
                        {{ $headerTitle }}
                    </h2>

                    <div class="flex items-center gap-2">
                        <a
                            href="{{ route('dashboard', array_merge($baseParams, ['view' => $viewMode, 'date' => $todayString, 'month' => $todayMonthString])) }}"
                            @class([
                                'px-3 py-1 rounded-full text-xs font-semibold transition-colors',
                                'bg-lime-pulse text-plum-950' => $isToday,
                                'bg-white/18 text-white hover:bg-white/30' => ! $isToday,
                            ])
                        >
                            Hari Ini
                        </a>
                        <a
                            href="{{ $navUrl($prevDate) }}"
                            aria-label="Sebelumnya"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/18 hover:bg-white/30 transition-colors"
                        >
                            <x-icon name="chevron-left" class="w-4 h-4" />
                        </a>
                        <a
                            href="{{ $navUrl($nextDate) }}"
                            aria-label="Berikutnya"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/18 hover:bg-white/30 transition-colors"
                        >
                            <x-icon name="chevron-right" class="w-4 h-4" />
                        </a>
                    </div>
                </div>

                {{-- White Inner Schedule Surface --}}
                <div class="rounded-[18px] bg-white dark:bg-[#1E1D33] shadow-inner overflow-hidden">
                    {{-- ================= DAILY VIEW ================= --}}
                    @if ($viewMode === 'daily')
                        <div class="p-4 sm:p-6">
                            <div class="flex items-center justify-between pb-4 mb-4 border-b border-paper-border dark:border-[#343254]">
                                <div>
                                    <p class="text-xs font-mono uppercase tracking-wider text-ink-500 dark:text-slate-400">
                                        GMT+8 &middot; WITA
                                    </p>
                                    <p class="text-base font-bold text-ink-900 dark:text-slate-100">
                                        {{ $selectedDate->copy()->locale('id')->translatedFormat('l, d F Y') }}
                                    </p>
                                </div>
                                <span class="rounded-full bg-paper-subtle px-3 py-1 text-xs font-semibold text-plum-900 dark:bg-white/10 dark:text-slate-200">
                                    {{ $agendas->total() }} agenda
                                </span>
                            </div>

                            @if ($agendas->isEmpty())
                                <div class="py-12 px-4 text-center space-y-3">
                                    <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-paper-subtle text-lavender-600 dark:bg-white/10 dark:text-lime-pulse">
                                        <x-icon name="calendar" class="w-6 h-6" />
                                    </div>
                                    <p class="text-base font-bold text-ink-900 dark:text-slate-100">
                                        Belum ada agenda pada tanggal ini
                                    </p>
                                    <p class="text-sm text-ink-600 dark:text-slate-300 max-w-md mx-auto">
                                        Catat rapat, kunjungan tamu perusahaan, atau kegiatan lain secara manual maupun otomatis dengan AI.
                                    </p>
                                    <div class="pt-2 flex flex-wrap justify-center gap-2.5">
                                        <a
                                            href="{{ route('agendas.create') }}"
                                            class="inline-flex items-center gap-1.5 min-h-[42px] px-4 rounded-full bg-plum-900 text-xs font-semibold text-white hover:bg-plum-950 dark:bg-white dark:text-plum-950"
                                        >
                                            <x-icon name="plus" class="w-4 h-4" />
                                            <span>Tambah Agenda</span>
                                        </a>
                                        <a
                                            href="{{ route('agendas.ai.create') }}"
                                            class="inline-flex items-center gap-1.5 min-h-[42px] px-4 rounded-full bg-lime-pulse text-xs font-bold text-plum-950 hover:brightness-95"
                                        >
                                            <x-icon name="sparkles" class="w-4 h-4" />
                                            <span>Buat dengan AI</span>
                                        </a>
                                    </div>
                                </div>
                            @else
                                <div class="space-y-3">
                                    @foreach ($agendas as $agenda)
                                        @php
                                            $startTime = $agenda->started_at?->timezone('Asia/Makassar')->format('H:i');
                                            $endTime = $agenda->ended_at?->timezone('Asia/Makassar')->format('H:i');
                                            $blockStyle = $eventBlockClasses($agenda->category?->form_type, $agenda->category?->color);
                                        @endphp
                                        <div class="grid grid-cols-1 sm:grid-cols-[96px_minmax(0,1fr)] gap-2 sm:gap-4 items-stretch">
                                            {{-- Left Time Gutter --}}
                                            <div class="flex sm:flex-col sm:items-end sm:justify-center gap-1.5 pt-1 sm:pt-0">
                                                <span class="font-mono text-sm font-bold text-ink-900 dark:text-slate-100">{{ $startTime }}</span>
                                                @if ($endTime)
                                                    <span class="font-mono text-xs text-ink-500 dark:text-slate-400">s.d. {{ $endTime }}</span>
                                                @endif
                                            </div>

                                            {{-- Agenda Event Card --}}
                                            <a
                                                href="{{ route('agendas.show', $agenda) }}"
                                                class="group block rounded-2xl p-4 transition-all {{ $blockStyle }}"
                                            >
                                                <div class="flex flex-wrap items-start justify-between gap-2">
                                                    <div class="min-w-0 flex-1 space-y-1">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <span class="inline-flex items-center rounded-full bg-black/10 px-2.5 py-0.5 text-[11px] font-semibold">
                                                                {{ $agenda->category?->name ?? 'Tanpa Kategori' }}
                                                            </span>
                                                            @if ($agenda->is_ai_draft)
                                                                <span class="inline-flex items-center gap-1 rounded-full bg-plum-900 px-2.5 py-0.5 text-[11px] font-semibold text-lime-pulse">
                                                                    <x-icon name="sparkles" class="w-3 h-3" />
                                                                    <span>Draf AI</span>
                                                                </span>
                                                            @endif
                                                            @if ($agenda->guestVisit?->has_job_vacancy || $agenda->job_vacancies_count > 0 || $agenda->vacancy_flyers_count > 0)
                                                                @php
                                                                    $vacSummary = [];
                                                                    if ($agenda->job_vacancies_count > 0) {
                                                                        $vacSummary[] = $agenda->job_vacancies_count.' Lowongan';
                                                                    }
                                                                    if ($agenda->vacancy_flyers_count > 0) {
                                                                        $vacSummary[] = $agenda->vacancy_flyers_count.' Flyer';
                                                                    }
                                                                @endphp
                                                                <span class="inline-flex items-center gap-1 rounded-full bg-white/85 px-2.5 py-0.5 text-[11px] font-semibold text-plum-950">
                                                                    <x-icon name="briefcase" class="w-3 h-3" />
                                                                    <span>{{ count($vacSummary) ? implode(' · ', $vacSummary) : 'Info Lowongan' }}</span>
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <h3 class="text-base font-bold leading-snug break-words">
                                                            {{ $agenda->title }}
                                                        </h3>

                                                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs opacity-90 pt-0.5">
                                                            <span class="inline-flex items-center gap-1">
                                                                <x-icon name="map-pin" class="w-3.5 h-3.5 shrink-0" />
                                                                <span>{{ $agenda->location }}</span>
                                                            </span>
                                                            @if ($agenda->guestVisit)
                                                                <span class="inline-flex items-center gap-1 font-medium">
                                                                    <x-icon name="building" class="w-3.5 h-3.5 shrink-0" />
                                                                    <span>{{ $agenda->guestVisit->company_name }}</span>
                                                                </span>
                                                            @endif
                                                            @if ($agenda->photos_count > 0)
                                                                <span class="inline-flex items-center gap-1">
                                                                    <x-icon name="photo" class="w-3.5 h-3.5 shrink-0" />
                                                                    <span>{{ $agenda->photos_count }} foto</span>
                                                                </span>
                                                            @endif
                                                            @if ($agenda->documents_count > 0)
                                                                <span class="inline-flex items-center gap-1">
                                                                    <x-icon name="document" class="w-3.5 h-3.5 shrink-0" />
                                                                    <span>{{ $agenda->documents_count }} dokumen</span>
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <div class="flex items-center gap-2 shrink-0">
                                                        @if ($agenda->user)
                                                            <span
                                                                title="{{ $agenda->user->name }}"
                                                                class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/85 text-[11px] font-bold text-plum-950 shadow-xs"
                                                            >
                                                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($agenda->user->name, 0, 2)) }}
                                                            </span>
                                                        @endif
                                                        <x-icon name="chevron-right" class="w-4 h-4 opacity-70 group-hover:translate-x-0.5 transition-transform" />
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>

                                @if ($agendas->hasPages())
                                    <div class="mt-5 pt-4 border-t border-paper-border dark:border-[#343254]">
                                        {{ $agendas->links() }}
                                    </div>
                                @endif
                            @endif
                        </div>

                    {{-- ================= WEEKLY VIEW (TimeFrame Time Grid) ================= --}}
                    @elseif ($viewMode === 'weekly')
                        @php
                            $firstHour = $weekHours[0] ?? 7;
                            $rowHeight = 64; // px per hour
                            $totalGridHeight = count($weekHours) * $rowHeight;
                            $nowHour = (int) $nowWita->format('G') + ((int) $nowWita->format('i') / 60);
                            $showNowLine = $nowHour >= $firstHour && $nowHour <= ($firstHour + count($weekHours));
                            $nowTopPx = max(0, ($nowHour - $firstHour) * $rowHeight);
                        @endphp
                        <div class="overflow-x-auto">
                            <div class="min-w-[740px]">
                                {{-- Day Columns Header --}}
                                <div class="grid grid-cols-[72px_repeat(7,minmax(0,1fr))] border-b border-paper-border dark:border-[#343254]">
                                    <div class="py-3.5 text-center font-mono text-[11px] font-medium text-ink-500 dark:text-slate-400">
                                        GMT+8
                                    </div>
                                    @foreach ($weekDays as $wd)
                                        <a
                                            href="{{ route('dashboard', array_merge($baseParams, ['view' => 'daily', 'date' => $wd['date'], 'month' => substr($wd['date'], 0, 7)])) }}"
                                            @class([
                                                'py-2.5 text-center border-l border-paper-border/70 dark:border-[#343254] transition-colors hover:bg-paper-subtle dark:hover:bg-white/5',
                                                'bg-paper-subtle/70 dark:bg-white/5' => $wd['is_selected'] || $wd['is_today'],
                                            ])
                                        >
                                            <span @class([
                                                'block text-base font-bold leading-tight',
                                                'text-plum-900 dark:text-lime-pulse' => $wd['is_selected'] || $wd['is_today'],
                                                'text-ink-600 dark:text-slate-300' => ! ($wd['is_selected'] || $wd['is_today']),
                                            ])>{{ $wd['day_num'] }}</span>
                                            <span class="block text-[11px] font-medium text-ink-500 dark:text-slate-400">{{ $wd['day_short'] }}</span>
                                        </a>
                                    @endforeach
                                </div>

                                {{-- Hourly Body --}}
                                <div class="relative grid grid-cols-[72px_repeat(7,minmax(0,1fr))]" style="height: {{ $totalGridHeight }}px;">
                                    {{-- Hour Labels Column --}}
                                    <div class="relative border-r border-paper-border/70 dark:border-[#343254]">
                                        @foreach ($weekHours as $idx => $hour)
                                            <div
                                                class="absolute inset-x-0 pr-2 text-right font-mono text-[11px] text-ink-500 dark:text-slate-400"
                                                style="top: {{ $idx * $rowHeight + 6 }}px;"
                                            >
                                                {{ sprintf('%02d:00', $hour) }}
                                            </div>
                                        @endforeach
                                    </div>

                                    {{-- Horizontal Guide Lines --}}
                                    <div class="pointer-events-none absolute inset-y-0 left-[72px] right-0">
                                        @foreach ($weekHours as $idx => $hour)
                                            @if ($idx > 0)
                                                <div
                                                    class="absolute inset-x-0 border-t border-paper-border/70 dark:border-[#343254]/70"
                                                    style="top: {{ $idx * $rowHeight }}px;"
                                                ></div>
                                            @endif
                                        @endforeach

                                        @if ($showNowLine)
                                            <div
                                                class="absolute inset-x-0 z-20 flex items-center"
                                                style="top: {{ $nowTopPx }}px;"
                                            >
                                                <span class="-ml-1.5 h-2.5 w-2.5 rounded-full bg-lavender-600 dark:bg-lime-pulse"></span>
                                                <span class="h-[1.5px] flex-1 bg-lavender-500/80 dark:bg-lime-pulse/80"></span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Day Columns with Positioned Event Cards --}}
                                    @foreach ($weekDays as $wd)
                                        <div class="relative border-l border-paper-border/50 dark:border-[#343254]/60">
                                            @foreach ($wd['agendas'] as $agenda)
                                                @php
                                                    $startWita = $agenda->started_at->timezone('Asia/Makassar');
                                                    $endWita = $agenda->ended_at ? $agenda->ended_at->timezone('Asia/Makassar') : $startWita->copy()->addHour();
                                                    $startOffset = ((int) $startWita->format('G') + ((int) $startWita->format('i') / 60)) - $firstHour;
                                                    $durationHours = max(0.75, $startWita->diffInMinutes($endWita) / 60);
                                                    $topPx = max(2, $startOffset * $rowHeight + 2);
                                                    $heightPx = max(46, min($totalGridHeight - $topPx - 2, $durationHours * $rowHeight - 4));
                                                    $blockStyle = $eventBlockClasses($agenda->category?->form_type, $agenda->category?->color);
                                                @endphp
                                                <a
                                                    href="{{ route('agendas.show', $agenda) }}"
                                                    title="{{ $agenda->title }} ({{ $startWita->format('H:i') }} - {{ $endWita->format('H:i') }})"
                                                    class="absolute left-1 right-1 z-10 overflow-hidden rounded-2xl p-2 shadow-xs transition-transform hover:scale-[1.01] {{ $blockStyle }}"
                                                    style="top: {{ $topPx }}px; height: {{ $heightPx }}px;"
                                                >
                                                    <p class="text-[11px] font-bold leading-tight line-clamp-2">
                                                        {{ $agenda->title }}
                                                    </p>
                                                    <p class="mt-0.5 font-mono text-[10px] opacity-85">
                                                        {{ $startWita->format('H:i') }}–{{ $endWita->format('H:i') }}
                                                    </p>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                    {{-- ================= MONTHLY VIEW ================= --}}
                    @else
                        <div class="p-3 sm:p-5">
                            <div class="grid grid-cols-7 text-center text-xs font-semibold text-ink-500 dark:text-slate-400 pb-2">
                                <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                            </div>
                            <div class="grid grid-cols-7 gap-1.5">
                                @foreach ($calendarDays as $cell)
                                    @php
                                        $cellAgendas = $monthlyAgendasByDate->get($cell['date'], collect());
                                    @endphp
                                    <div @class([
                                        'min-h-[96px] sm:min-h-[112px] rounded-2xl border p-2 flex flex-col gap-1 transition-colors',
                                        'border-plum-900/40 bg-paper-subtle/60 dark:border-lime-pulse/50 dark:bg-white/5' => $cell['is_selected'],
                                        'border-paper-border bg-white dark:border-[#343254] dark:bg-[#222038]' => ! $cell['is_selected'] && $cell['in_month'],
                                        'border-transparent bg-paper-subtle/30 opacity-55 dark:bg-white/[0.02]' => ! $cell['is_selected'] && ! $cell['in_month'],
                                    ])>
                                        <a
                                            href="{{ route('dashboard', array_merge($baseParams, ['view' => 'daily', 'date' => $cell['date'], 'month' => $cell['month']])) }}"
                                            @class([
                                                'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold',
                                                'bg-lime-pulse text-plum-950' => $cell['is_selected'] || $cell['is_today'],
                                                'text-ink-700 hover:bg-paper-subtle dark:text-slate-200' => ! ($cell['is_selected'] || $cell['is_today']),
                                            ])
                                        >
                                            {{ $cell['day'] }}
                                        </a>

                                        <div class="space-y-1 flex-1 min-w-0">
                                            @foreach ($cellAgendas->take(3) as $item)
                                                @php
                                                    $pillStyle = $eventBlockClasses($item->category?->form_type, $item->category?->color);
                                                @endphp
                                                <a
                                                    href="{{ route('agendas.show', $item) }}"
                                                    class="block truncate rounded-lg px-1.5 py-0.5 text-[10px] font-semibold {{ $pillStyle }}"
                                                    title="{{ $item->title }}"
                                                >
                                                    {{ $item->started_at->timezone('Asia/Makassar')->format('H:i') }} {{ $item->title }}
                                                </a>
                                            @endforeach
                                            @if ($cellAgendas->count() > 3)
                                                <a
                                                    href="{{ route('dashboard', array_merge($baseParams, ['view' => 'daily', 'date' => $cell['date'], 'month' => $cell['month']])) }}"
                                                    class="block px-1 text-[10px] font-semibold text-accent-600 dark:text-lime-pulse"
                                                >
                                                    +{{ $cellAgendas->count() - 3 }} lainnya
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
