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
<body class="min-h-full bg-paper text-ink-900 dark:bg-[#0F1720] dark:text-slate-100 flex flex-col">
    <header class="w-full max-w-5xl mx-auto px-4 sm:px-6 pt-5 flex items-center justify-between">
        <x-brand-logo />
        <button
            type="button"
            x-data
            @click="$store.theme.toggle()"
            :aria-label="$store.theme.dark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'"
            class="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-[6px] border border-paper-border bg-white text-xs font-medium text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#16212E] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
        >
            <x-icon name="sun" class="w-4 h-4" x-show="$store.theme.dark" x-cloak />
            <x-icon name="moon" class="w-4 h-4" x-show="!$store.theme.dark" />
            <span x-text="$store.theme.dark ? 'Mode Terang' : 'Mode Gelap'"></span>
        </button>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10">
        @yield('content')
    </main>

    <footer class="py-5 px-4 text-center text-xs text-ink-500 dark:text-slate-400">
        <p>Aplikasi Internal Balai Pelatihan Vokasi dan Produktivitas (BPVP) Kendari &middot; Zona Waktu WITA</p>
    </footer>
</body>
</html>
