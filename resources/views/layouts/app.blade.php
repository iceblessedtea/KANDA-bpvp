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
    class="min-h-full bg-paper text-ink-900 dark:bg-[#0F1720] dark:text-slate-100"
    x-data="{
        mobileMenuOpen: false,
        sidebarCollapsed: false,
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
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[6px] focus:bg-navy-800 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    @php
        $user = auth()->user();
        $isDashboard = request()->routeIs('dashboard');
        $isCreateAgenda = request()->routeIs('agendas.create');
        $isAgendaSection = request()->routeIs('agendas.*') && ! $isCreateAgenda;
        $isUsers = request()->routeIs('admin.users.*');
        $isCategories = request()->routeIs('admin.categories.*');
        $isProfile = request()->routeIs('profile.*');
        $isNotifications = request()->routeIs('notifications.*');
        $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
    @endphp

    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Desktop Institutional Sidebar Shell --}}
        <aside
            :class="sidebarCollapsed ? 'w-[76px]' : 'w-64'"
            class="hidden lg:flex lg:flex-col lg:shrink-0 border-r border-paper-border bg-white dark:bg-[#16212E] dark:border-[#273647] transition-[width] duration-150"
            aria-label="Navigasi utama"
        >
            <div class="h-16 px-4 flex items-center justify-between border-b border-paper-border dark:border-[#273647]">
                <a href="{{ route('dashboard') }}" class="min-w-0" aria-label="KANDA BPVP Kendari, kembali ke Dashboard">
                    <div x-show="!sidebarCollapsed">
                        <x-brand-logo />
                    </div>
                    <div x-show="sidebarCollapsed" x-cloak>
                        <x-brand-logo :compact="true" />
                    </div>
                </a>
                <button
                    type="button"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    :aria-expanded="(!sidebarCollapsed).toString()"
                    aria-label="Ciutkan atau lebarkan bilah navigasi"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-[6px] text-ink-600 hover:bg-paper-subtle hover:text-ink-900 dark:text-slate-300 dark:hover:bg-[#1E2C3C] dark:hover:text-white"
                >
                    <x-icon name="panel-left" class="w-4 h-4" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6" aria-label="Menu aplikasi">
                <div>
                    <p
                        x-show="!sidebarCollapsed"
                        class="px-2.5 mb-2 text-xs font-semibold text-ink-500 dark:text-slate-400"
                    >
                        Kegiatan Harian
                    </p>
                    <ul class="space-y-1">
                        <li>
                            <a
                                href="{{ route('dashboard') }}"
                                title="Dashboard Harian"
                                @class([
                                    'relative flex items-center gap-3 min-h-[44px] px-2.5 rounded-[6px] text-sm transition-colors',
                                    'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isDashboard || $isAgendaSection,
                                    'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! ($isDashboard || $isAgendaSection),
                                ])
                                @if ($isDashboard || $isAgendaSection) aria-current="page" @endif
                            >
                                @if ($isDashboard || $isAgendaSection)
                                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                @endif
                                <x-icon name="calendar" class="w-5 h-5 shrink-0" />
                                <span x-show="!sidebarCollapsed" class="truncate">Dashboard Harian</span>
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ route('agendas.create') }}"
                                title="Tambah Agenda"
                                @class([
                                    'relative flex items-center gap-3 min-h-[44px] px-2.5 rounded-[6px] text-sm transition-colors',
                                    'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isCreateAgenda,
                                    'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isCreateAgenda,
                                ])
                                @if ($isCreateAgenda) aria-current="page" @endif
                            >
                                @if ($isCreateAgenda)
                                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                @endif
                                <x-icon name="plus" class="w-5 h-5 shrink-0" />
                                <span x-show="!sidebarCollapsed" class="truncate">Tambah Agenda</span>
                            </a>
                        </li>
                    </ul>
                </div>

                @if ($user?->isAdmin())
                    <div>
                        <p
                            x-show="!sidebarCollapsed"
                            class="px-2.5 mb-2 text-xs font-semibold text-ink-500 dark:text-slate-400"
                        >
                            Administrasi
                        </p>
                        <ul class="space-y-1">
                            <li>
                                <a
                                    href="{{ route('admin.users.index') }}"
                                    title="Manajemen Pengguna"
                                    @class([
                                        'relative flex items-center gap-3 min-h-[44px] px-2.5 rounded-[6px] text-sm transition-colors',
                                        'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isUsers,
                                        'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isUsers,
                                    ])
                                    @if ($isUsers) aria-current="page" @endif
                                >
                                    @if ($isUsers)
                                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                    @endif
                                    <x-icon name="users" class="w-5 h-5 shrink-0" />
                                    <span x-show="!sidebarCollapsed" class="truncate">Pengguna</span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('admin.categories.index') }}"
                                    title="Master Kategori"
                                    @class([
                                        'relative flex items-center gap-3 min-h-[44px] px-2.5 rounded-[6px] text-sm transition-colors',
                                        'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isCategories,
                                        'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isCategories,
                                    ])
                                    @if ($isCategories) aria-current="page" @endif
                                >
                                    @if ($isCategories)
                                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                    @endif
                                    <x-icon name="tag" class="w-5 h-5 shrink-0" />
                                    <span x-show="!sidebarCollapsed" class="truncate">Master Kategori</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                <div>
                    <p
                        x-show="!sidebarCollapsed"
                        class="px-2.5 mb-2 text-xs font-semibold text-ink-500 dark:text-slate-400"
                    >
                        Akun
                    </p>
                    <ul class="space-y-1">
                        <li>
                            <a
                                href="{{ route('notifications.index') }}"
                                title="Notifikasi"
                                @class([
                                    'relative flex items-center gap-3 min-h-[44px] px-2.5 rounded-[6px] text-sm transition-colors',
                                    'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isNotifications,
                                    'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isNotifications,
                                ])
                                @if ($isNotifications) aria-current="page" @endif
                            >
                                @if ($isNotifications)
                                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                @endif
                                <x-icon name="bell" class="w-5 h-5 shrink-0" />
                                <span x-show="!sidebarCollapsed" class="truncate">Notifikasi</span>
                                @if ($unreadCount > 0)
                                    <span x-show="!sidebarCollapsed" class="ml-auto inline-flex min-w-5 h-5 items-center justify-center rounded-full bg-accent-600 px-1.5 text-xs font-semibold text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                                @endif
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ route('profile.edit') }}"
                                title="Profil & Password"
                                @class([
                                    'relative flex items-center gap-3 min-h-[44px] px-2.5 rounded-[6px] text-sm transition-colors',
                                    'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isProfile,
                                    'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isProfile,
                                ])
                                @if ($isProfile) aria-current="page" @endif
                            >
                                @if ($isProfile)
                                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                @endif
                                <x-icon name="user" class="w-5 h-5 shrink-0" />
                                <span x-show="!sidebarCollapsed" class="truncate">Profil & Password</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="p-3 border-t border-paper-border dark:border-[#273647] space-y-2">
                <div class="flex items-center gap-2.5 px-2 py-1.5" x-show="!sidebarCollapsed">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-[6px] bg-paper-subtle text-navy-900 font-semibold text-xs border border-paper-border dark:bg-[#1E2C3C] dark:text-slate-200 dark:border-[#334559]">
                        {{ $user?->initials() }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink-900 dark:text-slate-100 truncate">{{ $user?->name }}</p>
                        <p class="text-xs text-ink-500 dark:text-slate-400 truncate">
                            {{ $user?->isAdmin() ? 'Admin' : 'Staff' }}@if ($user?->position) &middot; {{ $user->position }}@endif
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5" :class="sidebarCollapsed ? 'flex-col' : ''">
                    <button
                        type="button"
                        @click="$store.theme.toggle()"
                        :aria-label="$store.theme.dark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'"
                        class="flex-1 inline-flex items-center justify-center gap-2 min-h-[40px] px-2.5 rounded-[6px] border border-paper-border bg-paper text-xs font-medium text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#0F1720] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                    >
                        <x-icon name="sun" class="w-4 h-4 shrink-0" x-show="$store.theme.dark" x-cloak />
                        <x-icon name="moon" class="w-4 h-4 shrink-0" x-show="!$store.theme.dark" />
                        <span x-show="!sidebarCollapsed" x-text="$store.theme.dark ? 'Mode Terang' : 'Mode Gelap'"></span>
                    </button>

                    <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                        @csrf
                        <button
                            type="submit"
                            title="Keluar"
                            aria-label="Keluar dari aplikasi"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-2.5 rounded-[6px] border border-paper-border text-xs font-medium text-ink-700 hover:bg-rose-50 hover:text-rose-800 hover:border-rose-200 dark:border-[#334559] dark:text-slate-300 dark:hover:bg-rose-950/60 dark:hover:text-rose-200 dark:hover:border-rose-800"
                        >
                            <x-icon name="logout" class="w-4 h-4 shrink-0" />
                            <span x-show="!sidebarCollapsed">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Right Content Column --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Mobile Top Bar --}}
            <header class="lg:hidden sticky top-0 z-30 h-15 px-3.5 flex items-center justify-between border-b border-paper-border bg-white shadow-xs dark:bg-[#16212E] dark:border-[#273647]">
                <div class="flex items-center gap-2 min-w-0">
                    <button
                        type="button"
                        @click="openMobileMenu($el)"
                        aria-label="Buka menu navigasi"
                        :aria-expanded="mobileMenuOpen.toString()"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[6px] text-ink-800 hover:bg-paper-subtle dark:text-slate-100 dark:hover:bg-[#1E2C3C]"
                    >
                        <x-icon name="menu" class="w-5 h-5" />
                    </button>
                    <a href="{{ route('dashboard') }}" class="min-w-0" aria-label="KANDA BPVP Kendari, kembali ke Dashboard">
                        <x-brand-logo />
                    </a>
                </div>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        @click="$store.theme.toggle()"
                        :aria-label="$store.theme.dark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-[6px] text-ink-700 hover:bg-paper-subtle dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                    >
                        <x-icon name="sun" class="w-5 h-5" x-show="$store.theme.dark" x-cloak />
                        <x-icon name="moon" class="w-5 h-5" x-show="!$store.theme.dark" />
                    </button>
                    <a
                        href="{{ route('notifications.index') }}"
                        aria-label="Notifikasi{{ $unreadCount > 0 ? ', '.$unreadCount.' belum dibaca' : '' }}"
                        class="relative inline-flex h-11 w-11 items-center justify-center rounded-[6px] text-ink-700 hover:bg-paper-subtle dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                    >
                        <x-icon name="bell" class="w-5 h-5" />
                        @if ($unreadCount > 0)
                            <span class="absolute right-1 top-1 inline-flex min-w-4 h-4 items-center justify-center rounded-full bg-accent-600 px-1 text-[10px] font-semibold leading-none text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                        @endif
                    </a>
                    <a
                        href="{{ route('profile.edit') }}"
                        aria-label="Profil akun {{ $user?->name }}"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-[6px] text-xs font-semibold text-navy-900 bg-paper-subtle border border-paper-border dark:bg-[#1E2C3C] dark:text-slate-100 dark:border-[#334559]"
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
                    class="fixed inset-0 bg-slate-950/55"
                    @click="closeMobileMenu()"
                    aria-hidden="true"
                ></div>

                <div class="relative z-10 w-[290px] max-w-[85vw] h-full bg-white dark:bg-[#16212E] border-r border-paper-border dark:border-[#273647] flex flex-col shadow-xl">
                    <div class="h-15 px-4 flex items-center justify-between border-b border-paper-border dark:border-[#273647]">
                        <x-brand-logo />
                        <button
                            type="button"
                            x-ref="mobileCloseBtn"
                            @click="closeMobileMenu()"
                            aria-label="Tutup menu navigasi"
                            class="inline-flex h-11 w-11 items-center justify-center rounded-[6px] text-ink-700 hover:bg-paper-subtle dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                        >
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Menu mobile">
                        <div>
                            <p class="px-3 mb-1.5 text-xs font-semibold text-ink-500 dark:text-slate-400">Kegiatan Harian</p>
                            <ul class="space-y-1">
                                <li>
                                    <a
                                        href="{{ route('dashboard') }}"
                                        @class([
                                            'relative flex items-center gap-3 min-h-[44px] px-3 rounded-[6px] text-sm',
                                            'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isDashboard || $isAgendaSection,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! ($isDashboard || $isAgendaSection),
                                        ])
                                    >
                                        @if ($isDashboard || $isAgendaSection)
                                            <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                        @endif
                                        <x-icon name="calendar" class="w-5 h-5 shrink-0" />
                                        <span>Dashboard Harian</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('agendas.create') }}"
                                        @class([
                                            'relative flex items-center gap-3 min-h-[44px] px-3 rounded-[6px] text-sm',
                                            'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isCreateAgenda,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isCreateAgenda,
                                        ])
                                    >
                                        @if ($isCreateAgenda)
                                            <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                        @endif
                                        <x-icon name="plus" class="w-5 h-5 shrink-0" />
                                        <span>Tambah Agenda</span>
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
                                                'relative flex items-center gap-3 min-h-[44px] px-3 rounded-[6px] text-sm',
                                                'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isUsers,
                                                'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isUsers,
                                            ])
                                        >
                                            @if ($isUsers)
                                                <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                            @endif
                                            <x-icon name="users" class="w-5 h-5 shrink-0" />
                                            <span>Pengguna</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a
                                            href="{{ route('admin.categories.index') }}"
                                            @class([
                                                'relative flex items-center gap-3 min-h-[44px] px-3 rounded-[6px] text-sm',
                                                'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isCategories,
                                                'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isCategories,
                                            ])
                                        >
                                            @if ($isCategories)
                                                <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                            @endif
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
                                            'relative flex items-center gap-3 min-h-[44px] px-3 rounded-[6px] text-sm',
                                            'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isNotifications,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isNotifications,
                                        ])
                                    >
                                        <x-icon name="bell" class="w-5 h-5 shrink-0" />
                                        <span>Notifikasi</span>
                                        @if ($unreadCount > 0)
                                            <span class="ml-auto inline-flex min-w-5 h-5 items-center justify-center rounded-full bg-accent-600 px-1.5 text-xs font-semibold text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('profile.edit') }}"
                                        @class([
                                            'relative flex items-center gap-3 min-h-[44px] px-3 rounded-[6px] text-sm',
                                            'bg-navy-100 text-navy-900 font-semibold dark:bg-[#1E354D] dark:text-white' => $isProfile,
                                            'text-ink-700 hover:bg-paper-subtle dark:text-slate-300 dark:hover:bg-[#1E2C3C]' => ! $isProfile,
                                        ])
                                    >
                                        @if ($isProfile)
                                            <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent-600 dark:bg-[#E0863B]" aria-hidden="true"></span>
                                        @endif
                                        <x-icon name="user" class="w-5 h-5 shrink-0" />
                                        <span>Profil & Password</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </nav>

                    <div class="p-4 border-t border-paper-border dark:border-[#273647] space-y-3">
                        <div class="text-sm">
                            <p class="font-semibold text-ink-900 dark:text-slate-100">{{ $user?->name }}</p>
                            <p class="text-xs text-ink-500 dark:text-slate-400">{{ $user?->email }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-rose-300 bg-rose-50 text-sm font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200 dark:hover:bg-rose-950"
                            >
                                <x-icon name="logout" class="w-4 h-4" />
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Main Content Area --}}
            <main id="main-content" class="flex-1 w-full max-w-6xl mx-auto px-3.5 sm:px-6 lg:px-8 py-5 sm:py-7 pb-24 lg:pb-10">
                @if (session('status'))
                    <div
                        role="status"
                        class="mb-5 flex items-start gap-3 rounded-[8px] border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-100"
                    >
                        <x-icon name="check" class="w-5 h-5 shrink-0 text-emerald-700 dark:text-emerald-300 mt-0.5" />
                        <p class="font-medium">{{ session('status') }}</p>
                    </div>
                @endif

                @if ($errors->has('general'))
                    <div
                        role="alert"
                        class="mb-5 flex items-start gap-3 rounded-[8px] border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-950 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-100"
                    >
                        <x-icon name="alert" class="w-5 h-5 shrink-0 text-rose-700 dark:text-rose-300 mt-0.5" />
                        <p class="font-medium">{{ $errors->first('general') }}</p>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-paper-border dark:border-[#273647] py-4 px-4 sm:px-6 lg:px-8 text-xs text-ink-500 dark:text-slate-400">
                <div class="max-w-6xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <p>KANDA: Sistem Pencatatan Agenda &amp; Dokumentasi Kegiatan Harian, BPVP Kendari.</p>
                    <p class="font-mono">Zona Waktu: Asia/Makassar (WITA)</p>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
