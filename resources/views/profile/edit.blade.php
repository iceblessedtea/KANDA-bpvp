@extends('layouts.app')

@section('title', 'Profil & Password')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">
                    Profil &amp; Keamanan Akun
                </h1>
                <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                    Informasi akun pegawai Anda dan pengaturan password login.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <section class="lg:col-span-5 kanda-card kanda-card-ruled p-5 sm:p-6">
                <div class="flex items-center gap-3.5 pb-4 border-b border-paper-border dark:border-[#273647]">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-[8px] bg-navy-800 text-white font-semibold text-base dark:bg-[#1E4D76]">
                        {{ $user->initials() }}
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-ink-900 dark:text-slate-100 truncate">{{ $user->name }}</h2>
                        <p class="text-sm text-ink-600 dark:text-slate-300 truncate">{{ $user->position ?: 'Pegawai BPVP Kendari' }}</p>
                    </div>
                </div>

                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500 dark:text-slate-400">Email</dt>
                        <dd class="font-medium text-ink-900 dark:text-slate-100 text-right break-all">{{ $user->email }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500 dark:text-slate-400">NIP</dt>
                        <dd class="font-mono text-ink-900 dark:text-slate-100 text-right">{{ $user->nip ?: '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500 dark:text-slate-400">Peran</dt>
                        <dd class="font-medium text-ink-900 dark:text-slate-100 text-right">{{ $user->isAdmin() ? 'Admin' : 'Staff' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500 dark:text-slate-400">Login terakhir</dt>
                        <dd class="font-mono text-xs text-ink-700 dark:text-slate-300 text-right">
                            {{ $user->last_login_at ? $user->last_login_at->timezone('Asia/Makassar')->translatedFormat('d M Y, H:i').' WITA' : 'Baru pertama kali' }}
                        </dd>
                    </div>
                </dl>

                <p class="mt-5 pt-4 border-t border-paper-border dark:border-[#273647] text-xs text-ink-500 dark:text-slate-400">
                    Untuk perubahan nama, NIP, atau jabatan, silakan hubungi Admin pengelola sistem.
                </p>
            </section>

            <section class="lg:col-span-7 kanda-card p-5 sm:p-6">
                <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">Ubah Password</h2>
                <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                    Gunakan minimal 8 karakter yang sulit ditebak untuk menjaga keamanan akun.
                </p>

                <form
                    method="POST"
                    action="{{ route('profile.password.update') }}"
                    class="mt-5 space-y-4"
                    x-data="{ submitting: false }"
                    @submit="submitting = true"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                            Password Saat Ini
                        </label>
                        <input
                            id="current_password"
                            type="password"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            class="kanda-input @error('current_password') border-rose-500 @enderror"
                        >
                        @error('current_password')
                            <p role="alert" class="mt-1.5 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                            Password Baru
                        </label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="kanda-input @error('password') border-rose-500 @enderror"
                        >
                        @error('password')
                            <p role="alert" class="mt-1.5 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">
                            Konfirmasi Password Baru
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="kanda-input"
                        >
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[6px] bg-navy-800 text-white text-sm font-semibold hover:bg-navy-900 disabled:opacity-60 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E] transition-colors"
                        >
                            <x-icon name="key" class="w-4 h-4" />
                            <span x-show="!submitting">Simpan Password Baru</span>
                            <span x-show="submitting" x-cloak>Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
