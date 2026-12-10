<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') | KANDA BPVP Kendari</title>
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
<body class="min-h-full text-ink-900 dark:text-slate-100 flex flex-col">
    <header class="w-full max-w-5xl mx-auto px-4 sm:px-6 pt-5 flex items-center justify-between">
        <x-brand-logo :light="true" />
        <div
            x-data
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
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10">
        @yield('content')
    </main>

    <footer class="py-5 px-4 text-center text-xs text-white/85 dark:text-slate-400">
        <p>Aplikasi Internal Balai Pelatihan Vokasi dan Produktivitas (BPVP) Kendari &middot; Zona Waktu WITA</p>
    </footer>
</body>
</html>
