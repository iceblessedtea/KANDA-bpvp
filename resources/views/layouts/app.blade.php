<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kalender Agenda') | KANDA BPVP Kendari</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-kanda.png') }}">

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('kanda_theme');
                if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-full text-ink-900 dark:text-slate-100"
    x-data="{
        mobileMenuOpen: false,
        lastTrigger: null,
        openMobileMenu(el) {
            this.lastTrigger = el;
            this.mobileMenuOpen = true;
            this.$nextTick(() => this.$refs.mobileCloseBtn?.focus());
        },
        closeMobileMenu() {
            this.mobileMenuOpen = false;
            this.$nextTick(() => this.lastTrigger?.focus());
        }
    }"
    @keydown.escape.window="if (mobileMenuOpen) closeMobileMenu()"
>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-plum-900 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    @php
        $user = auth()->user();
        $isDashboard = request()->routeIs('dashboard');
        $isAiCreate = request()->routeIs('agendas.ai.*');
        $isCreateAgenda = request()->routeIs('agendas.create');
        $isAgendaSection = request()->routeIs('agendas.*') && ! $isCreateAgenda && ! $isAiCreate;
        $isUsers = request()->routeIs('admin.users.*');
        $isCategories = request()->routeIs('admin.categories.*');
        $isProfile = request()->routeIs('profile.*');
        $isNotifications = request()->routeIs('notifications.*');
        $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
        $fullCanvas = View::hasSection('full-canvas');
    @endphp

    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Desktop Left Icon Rail (TimeFrame style) --}}
        <aside
            class="hidden lg:flex lg:flex-col lg:items-center lg:w-[82px] lg:shrink-0 py-5 border-r border-white/20 bg-white/8 backdrop-blur-xs dark:border-white/8 dark:bg-[#141324]/60"
            aria-label="Navigasi utama"
        >
            <a
                href="{{ route('dashboard') }}"
                class="mb-8 inline-flex h-11 w-11 items-center justify-center rounded-full bg-white/90 p-1 shadow-sm ring-2 ring-white/40 transition-transform hover:scale-105"
                title="KANDA BPVP Kendari"
                aria-label="KANDA BPVP Kendari, kembali ke Dashboard"
            >
                <img
                    src="{{ asset('images/logo-kanda.png') }}"
                    alt="Logo KANDA"
                    width="36"
                    height="36"
                    class="h-full w-full rounded-full object-contain"
                >
            </a>

            <nav class="flex-1 flex flex-col items-center gap-3" aria-label="Menu aplikasi">
                <a
                    href="{{ route('dashboard') }}"
                    title="Kalender Agenda"
                    aria-label="Kalender Agenda"
                    @class([
                        'inline-flex h-11 w-11 items-center justify-center rounded-full transition-all',
                        'bg-plum-900 text-white shadow-md dark:bg-lime-pulse dark:text-plum-950' => $isDashboard || $isAgendaSection,
                        'bg-white/20 text-white hover:bg-white/35 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20' => ! ($isDashboard || $isAgendaSection),
                    ])
                    @if ($isDashboard) aria-current="page" @endif
                >
                    <x-icon name="calendar" class="w-5 h-5" />
                </a>

                <a
                    href="{{ route('agendas.create') }}"
                    title="Tambah Agenda"
                    aria-label="Tambah Agenda"
                    @class([
                        'inline-flex h-11 w-11 items-center justify-center rounded-full transition-all',
                        'bg-plum-900 text-white shadow-md dark:bg-lime-pulse dark:text-plum-950' => $isCreateAgenda,
                        'bg-white/20 text-white hover:bg-white/35 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20' => ! $isCreateAgenda,
                    ])
                    @if ($isCreateAgenda) aria-current="page" @endif
                >
                    <x-icon name="plus" class="w-5 h-5" />
                </a>

                <a
                    href="{{ route('agendas.ai.create') }}"
                    title="Buat Agenda dengan AI"
                    aria-label="Buat Agenda dengan AI"
                    @class([
                        'inline-flex h-11 w-11 items-center justify-center rounded-full transition-all',
                        'bg-plum-900 text-white shadow-md dark:bg-lime-pulse dark:text-plum-950' => $isAiCreate,
                        'bg-white/20 text-white hover:bg-white/35 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20' => ! $isAiCreate,
                    ])
                    @if ($isAiCreate) aria-current="page" @endif
                >
                    <x-icon name="sparkles" class="w-5 h-5" />
                </a>

                <a
                    href="{{ route('notifications.index') }}"
                    title="Notifikasi"
                    aria-label="Notifikasi{{ $unreadCount > 0 ? ', '.$unreadCount.' belum dibaca' : '' }}"
                    @class([
                        'relative inline-flex h-11 w-11 items-center justify-center rounded-full transition-all',
                        'bg-plum-900 text-white shadow-md dark:bg-lime-pulse dark:text-plum-950' => $isNotifications,
                        'bg-white/20 text-white hover:bg-white/35 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20' => ! $isNotifications,
                    ])
                    @if ($isNotifications) aria-current="page" @endif
                >
                    <x-icon name="bell" class="w-5 h-5" />
                    @if ($unreadCount > 0)
                        <span class="absolute -right-0.5 -top-0.5 inline-flex min-w-[18px] h-[18px] items-center justify-center rounded-full bg-lime-pulse px-1 text-[10px] font-bold leading-none text-plum-950 shadow-xs">
                            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                        </span>
                    @endif
                </a>

                @if ($user?->isAdmin())
                    <span class="my-1 h-px w-6 bg-white/25 dark:bg-white/12" aria-hidden="true"></span>

                    <a
                        href="{{ route('admin.users.index') }}"
                        title="Manajemen Pengguna"
                        aria-label="Manajemen Pengguna"
                        @class([
                            'inline-flex h-11 w-11 items-center justify-center rounded-full transition-all',
                            'bg-plum-900 text-white shadow-md dark:bg-lime-pulse dark:text-plum-950' => $isUsers,
                            'bg-white/20 text-white hover:bg-white/35 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20' => ! $isUsers,
                        ])
                        @if ($isUsers) aria-current="page" @endif
                    >
                        <x-icon name="users" class="w-5 h-5" />
                    </a>

                    <a
                        href="{{ route('admin.categories.index') }}"
                        title="Master Kategori"
                        aria-label="Master Kategori"
                        @class([
                            'inline-flex h-11 w-11 items-center justify-center rounded-full transition-all',
                            'bg-plum-900 text-white shadow-md dark:bg-lime-pulse dark:text-plum-950' => $isCategories,
                            'bg-white/20 text-white hover:bg-white/35 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20' => ! $isCategories,
                        ])
                        @if ($isCategories) aria-current="page" @endif
                    >
                        <x-icon name="tag" class="w-5 h-5" />
                    </a>
                @endif

                <a
                    href="{{ route('profile.edit') }}"
                    title="Profil & Password"
                    aria-label="Profil & Password"
                    @class([
                        'inline-flex h-11 w-11 items-center justify-center rounded-full transition-all',
                        'bg-plum-900 text-white shadow-md dark:bg-lime-pulse dark:text-plum-950' => $isProfile,
                        'bg-white/20 text-white hover:bg-white/35 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20' => ! $isProfile,
                    ])
                    @if ($isProfile) aria-current="page" @endif
                >
                    <x-icon name="user" class="w-5 h-5" />
                </a>
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="mt-6">
                @csrf
                <button
                    type="submit"
                    title="Keluar"
                    aria-label="Keluar dari akun"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-white/20 text-white hover:bg-rose-500/80 transition-colors dark:bg-white/10 dark:text-slate-200 dark:hover:bg-rose-600/80"
                >
                    <x-icon name="logout" class="w-5 h-5" />
                </button>
            </form>
        </aside>

        {{-- Right Main Column --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Desktop Top Bar (TimeFrame style) --}}
            <header class="hidden lg:flex items-center justify-between gap-4 px-7 pt-5 pb-3">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2.5 text-white">
                    <span class="text-xl font-bold tracking-tight">KANDA</span>
                    <span class="rounded-full bg-white/18 px-2.5 py-0.5 text-xs font-medium text-white/90">BPVP Kendari</span>
                </a>

                <div class="flex items-center justify-center">
                    @yield('topbar-center')
                </div>

                <div class="flex items-center gap-3">
                    {{-- Segmented Dark / Light Pill Toggle --}}
                    <div
                        class="inline-flex items-center rounded-full bg-white/20 p-1 text-xs font-semibold dark:bg-white/10"
                        role="group"
                        aria-label="Pilih tema tampilan"
                    >
                        <button
                            type="button"
                            @click="if (!$store.theme.dark) $store.theme.toggle()"
                            :class="$store.theme.dark ? 'bg-plum-900 text-lime-pulse shadow-xs' : 'text-white/85 hover:text-white'"
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 transition-all"
                        >
                            <x-icon name="moon" class="w-3.5 h-3.5" />
                            <span>Dark</span>
                        </button>
                        <button
                            type="button"
                            @click="if ($store.theme.dark) $store.theme.toggle()"
                            :class="!$store.theme.dark ? 'bg-white text-plum-900 shadow-xs' : 'text-slate-300 hover:text-white'"
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 transition-all"
                        >
                            <x-icon name="sun" class="w-3.5 h-3.5" />
                            <span>Light</span>
                        </button>
                    </div>

                    <a
                        href="{{ route('notifications.index') }}"
                        aria-label="Notifikasi{{ $unreadCount > 0 ? ', '.$unreadCount.' belum dibaca' : '' }}"
                        class="relative inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/20 text-white hover:bg-white/35 transition-colors dark:bg-white/10 dark:hover:bg-white/20"
                    >
                        <x-icon name="bell" class="w-4 h-4" />
                        @if ($unreadCount > 0)
                            <span class="absolute right-0.5 top-0.5 inline-flex min-w-4 h-4 items-center justify-center rounded-full bg-lime-pulse px-1 text-[10px] font-bold leading-none text-plum-950">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </a>

                    <a
                        href="{{ route('profile.edit') }}"
                        title="{{ $user?->name }} ({{ $user?->role === 'admin' ? 'Admin' : 'Staf' }})"
                        aria-label="Profil akun {{ $user?->name }}"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white text-xs font-bold text-plum-900 ring-2 ring-white/40 hover:ring-lime-pulse transition-all dark:bg-plum-800 dark:text-white dark:ring-white/20"
                    >
                        {{ $user?->initials() }}
                    </a>
                </div>
            </header>

            {{-- Mobile Top Bar --}}
            <header class="lg:hidden sticky top-0 z-30 h-15 px-3.5 flex items-center justify-between border-b border-white/20 bg-lavender-500/85 backdrop-blur-md dark:bg-[#19182B]/90 dark:border-white/10">
                <div class="flex items-center gap-2 min-w-0">
                    <button
                        type="button"
                        @click="openMobileMenu($el)"
                        aria-label="Buka menu navigasi"
                        :aria-expanded="mobileMenuOpen.toString()"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-white hover:bg-white/20"
                    >
                        <x-icon name="menu" class="w-5 h-5" />
                    </button>
                    <a href="{{ route('dashboard') }}" class="min-w-0" aria-label="KANDA BPVP Kendari, kembali ke Dashboard">
                        <x-brand-logo :light="true" />
                    </a>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="$store.theme.toggle()"
                        :aria-label="$store.theme.dark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/18 text-white hover:bg-white/30"
                    >
                        <x-icon name="sun" class="w-4 h-4" x-show="$store.theme.dark" x-cloak />
                        <x-icon name="moon" class="w-4 h-4" x-show="!$store.theme.dark" />
                    </button>
                    <a
                        href="{{ route('notifications.index') }}"
                        aria-label="Notifikasi{{ $unreadCount > 0 ? ', '.$unreadCount.' belum dibaca' : '' }}"
                        class="relative inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/18 text-white hover:bg-white/30"
                    >
                        <x-icon name="bell" class="w-4 h-4" />
                        @if ($unreadCount > 0)
                            <span class="absolute right-0.5 top-0.5 inline-flex min-w-4 h-4 items-center justify-center rounded-full bg-lime-pulse px-1 text-[10px] font-bold leading-none text-plum-950">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </a>
                    <a
                        href="{{ route('profile.edit') }}"
                        aria-label="Profil akun {{ $user?->name }}"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white text-xs font-bold text-plum-900 dark:bg-plum-800 dark:text-white"
                    >
                        {{ $user?->initials() }}
                    </a>
                </div>
            </header>

            {{-- Mobile Slide-Over Sheet --}}
            <div
                x-show="mobileMenuOpen"
                x-cloak
                class="lg:hidden fixed inset-0 z-40 flex"
                role="dialog"
                aria-modal="true"
                aria-label="Menu navigasi"
            >
                <div
                    class="fixed inset-0 bg-plum-950/60 backdrop-blur-xs"
                    @click="closeMobileMenu()"
                    aria-hidden="true"
                ></div>

                <div class="relative z-10 flex w-80 max-w-[85vw] flex-col bg-white shadow-2xl dark:bg-[#1E1D33]">
                    <div class="h-16 px-4 flex items-center justify-between border-b border-paper-border dark:border-[#343254]">
                        <x-brand-logo />
                        <button
                            type="button"
                            x-ref="mobileCloseBtn"
                            @click="closeMobileMenu()"
                            aria-label="Tutup menu navigasi"
                            class="inline-flex h-11 w-11 items-center justify-center rounded-full text-ink-700 hover:bg-paper-subtle dark:text-slate-200 dark:hover:bg-white/10"
                        >
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                        <div>
                            <p class="px-3 mb-1.5 text-xs font-semibold text-ink-500 dark:text-slate-400">Kegiatan Harian</p>
                            <ul class="space-y-1">
                                <li>
                                    <a
                                        href="{{ route('dashboard') }}"
                                        @class([
                                            'flex items-center gap-3 min-h-[44px] px-3.5 rounded-full text-sm transition-colors',
                                            'bg-plum-900 text-white font-semibold dark:bg-lime-pulse dark:text-plum-950' => $isDashboard || $isAgendaSection,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-white/10' => ! ($isDashboard || $isAgendaSection),
                                        ])
                                    >
                                        <x-icon name="calendar" class="w-5 h-5 shrink-0" />
                                        <span>Kalender Agenda</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('agendas.create') }}"
                                        @class([
                                            'flex items-center gap-3 min-h-[44px] px-3.5 rounded-full text-sm transition-colors',
                                            'bg-plum-900 text-white font-semibold dark:bg-lime-pulse dark:text-plum-950' => $isCreateAgenda,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-white/10' => ! $isCreateAgenda,
                                        ])
                                    >
                                        <x-icon name="plus" class="w-5 h-5 shrink-0" />
                                        <span>Tambah Agenda</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('agendas.ai.create') }}"
                                        @class([
                                            'flex items-center gap-3 min-h-[44px] px-3.5 rounded-full text-sm transition-colors',
                                            'bg-plum-900 text-white font-semibold dark:bg-lime-pulse dark:text-plum-950' => $isAiCreate,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-white/10' => ! $isAiCreate,
                                        ])
                                    >
                                        <x-icon name="sparkles" class="w-5 h-5 shrink-0" />
                                        <span>Buat dengan AI</span>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        @if ($user?->isAdmin())
                            <div>
                                <p class="px-3 mb-1.5 text-xs font-semibold text-ink-500 dark:text-slate-400">Administrasi</p>
                                <ul class="space-y-1">
                                    <li>
                                        <a
                                            href="{{ route('admin.users.index') }}"
                                            @class([
                                                'flex items-center gap-3 min-h-[44px] px-3.5 rounded-full text-sm',
                                                'bg-plum-900 text-white font-semibold dark:bg-lime-pulse dark:text-plum-950' => $isUsers,
                                                'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-white/10' => ! $isUsers,
                                            ])
                                        >
                                            <x-icon name="users" class="w-5 h-5 shrink-0" />
                                            <span>Pengguna</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a
                                            href="{{ route('admin.categories.index') }}"
                                            @class([
                                                'flex items-center gap-3 min-h-[44px] px-3.5 rounded-full text-sm',
                                                'bg-plum-900 text-white font-semibold dark:bg-lime-pulse dark:text-plum-950' => $isCategories,
                                                'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-white/10' => ! $isCategories,
                                            ])
                                        >
                                            <x-icon name="tag" class="w-5 h-5 shrink-0" />
                                            <span>Master Kategori</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        @endif

                        <div>
                            <p class="px-3 mb-1.5 text-xs font-semibold text-ink-500 dark:text-slate-400">Akun</p>
                            <ul class="space-y-1">
                                <li>
                                    <a
                                        href="{{ route('notifications.index') }}"
                                        @class([
                                            'flex items-center gap-3 min-h-[44px] px-3.5 rounded-full text-sm',
                                            'bg-plum-900 text-white font-semibold dark:bg-lime-pulse dark:text-plum-950' => $isNotifications,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-white/10' => ! $isNotifications,
                                        ])
                                    >
                                        <x-icon name="bell" class="w-5 h-5 shrink-0" />
                                        <span>Notifikasi</span>
                                        @if ($unreadCount > 0)
                                            <span class="ml-auto inline-flex min-w-5 h-5 items-center justify-center rounded-full bg-lime-pulse px-1.5 text-xs font-bold text-plum-950">
                                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                            </span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('profile.edit') }}"
                                        @class([
                                            'flex items-center gap-3 min-h-[44px] px-3.5 rounded-full text-sm',
                                            'bg-plum-900 text-white font-semibold dark:bg-lime-pulse dark:text-plum-950' => $isProfile,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-white/10' => ! $isProfile,
                                        ])
                                    >
                                        <x-icon name="user" class="w-5 h-5 shrink-0" />
                                        <span>Profil & Password</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </nav>

                    <div class="p-4 border-t border-paper-border dark:border-[#343254] space-y-3">
                        <div class="text-sm">
                            <p class="font-semibold text-ink-900 dark:text-slate-100">{{ $user?->name }}</p>
                            <p class="text-xs text-ink-500 dark:text-slate-400">{{ $user?->email }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-full border border-rose-300 bg-rose-50 text-sm font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200 dark:hover:bg-rose-950"
                            >
                                <x-icon name="logout" class="w-4 h-4" />
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Main Content --}}
            <main id="main-content" class="flex-1 w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-7 py-4 sm:py-5 pb-24 lg:pb-8">
                @if (session('status'))
                    <div
                        role="status"
                        aria-live="polite"
                        class="mb-4 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-white/95 px-4 py-3 text-sm text-emerald-900 shadow-sm dark:border-emerald-800 dark:bg-emerald-950/90 dark:text-emerald-100"
                    >
                        <x-icon name="check" class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-300 mt-0.5" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->has('general'))
                    <div
                        role="alert"
                        class="mb-4 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-white/95 px-4 py-3 text-sm text-rose-900 shadow-sm dark:border-rose-800 dark:bg-rose-950/90 dark:text-rose-100"
                    >
                        <x-icon name="alert" class="w-5 h-5 shrink-0 text-rose-600 dark:text-rose-300 mt-0.5" />
                        <span>{{ $errors->first('general') }}</span>
                    </div>
                @endif

                @if ($fullCanvas)
                    @yield('content')
                @else
                    <div class="rounded-[26px] bg-white/92 backdrop-blur-sm p-5 sm:p-7 shadow-lg border border-white/60 dark:bg-[#1E1D33]/95 dark:border-[#343254]">
                        @yield('content')
                    </div>
                @endif
            </main>
        </div>
    </div>

    {{-- Mobile Floating Action Button (FAB) on Dashboard --}}
    @if ($isDashboard)
        <a
            href="{{ route('agendas.create') }}"
            aria-label="Tambah Agenda Baru"
            class="lg:hidden fixed right-4 bottom-5 z-30 inline-flex items-center gap-2 min-h-[52px] px-5 rounded-full bg-plum-900 text-white text-sm font-semibold shadow-xl hover:bg-plum-950 dark:bg-lime-pulse dark:text-plum-950"
        >
            <x-icon name="plus" class="w-5 h-5" />
            <span>Tambah Agenda</span>
        </a>
    @endif

    @stack('scripts')
</body>
</html>
