@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="w-full max-w-md">
        <div class="kanda-card kanda-card-ruled p-6 sm:p-8 shadow-xs">
            <div class="mb-6">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">
                    Masuk ke KANDA
                </h1>
                <p class="mt-1.5 text-sm text-ink-600 dark:text-slate-300">
                    Sistem Pencatatan Agenda dan Dokumentasi Kegiatan Harian BPVP Kendari.
                </p>
            </div>

            <form
                method="POST"
                action="{{ route('login.store') }}"
                class="space-y-4"
                x-data="{ submitting: false }"
                @submit="submitting = true"
                novalidate
            >
                @csrf

                <div>
                    <label for="email" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                        Email Pegawai
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="nama@bpvpkendari.go.id"
                        class="kanda-input @error('email') border-rose-500 dark:border-rose-500 @enderror"
                    >
                    @error('email')
                        <p role="alert" class="mt-1.5 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                        Password
                    </label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password akun"
                        class="kanda-input @error('password') border-rose-500 dark:border-rose-500 @enderror"
                    >
                    @error('password')
                        <p role="alert" class="mt-1.5 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label for="remember" class="inline-flex items-center gap-2.5 min-h-[44px] text-sm text-ink-700 dark:text-slate-300">
                        <input
                            id="remember"
                            type="checkbox"
                            name="remember"
                            value="1"
                            @checked(old('remember'))
                            class="h-4 w-4 rounded border-slate-400 text-navy-800 focus:ring-accent-600 dark:bg-[#0F1720] dark:border-[#4D6580]"
                        >
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full inline-flex items-center justify-center gap-2 min-h-[46px] px-4 rounded-[6px] bg-navy-800 text-white text-sm font-semibold hover:bg-navy-900 active:bg-navy-900 disabled:opacity-60 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E] transition-colors"
                >
                    <span x-show="!submitting">Masuk ke KANDA</span>
                    <span x-show="submitting" x-cloak>Memverifikasi akun...</span>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-paper-border dark:border-[#273647] text-xs text-ink-600 dark:text-slate-400 leading-relaxed">
                Akun pegawai dibuat oleh pengelola sistem (Admin). Jika belum memiliki akun atau lupa password, hubungi Admin BPVP Kendari.
            </div>
        </div>
    </div>
@endsection
