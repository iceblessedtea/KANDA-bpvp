@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="space-y-5 max-w-2xl">
        <div>
            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-600 hover:text-navy-800 dark:text-slate-300 dark:hover:text-[#8BBCE8]">
                <x-icon name="chevron-left" class="w-4 h-4" />
                <span>Kembali ke Manajemen Pengguna</span>
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">Tambah Pengguna Baru</h1>
        </div>

        <form method="POST" action="{{ route('admin.users.store') }}" class="kanda-card kanda-card-ruled p-5 sm:p-6 space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Nama Lengkap *</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="150" class="kanda-input @error('name') border-rose-500 @enderror">
                @error('name')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Email *</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="191" placeholder="nama@bpvpkendari.go.id" class="kanda-input @error('email') border-rose-500 @enderror">
                @error('email')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="nip" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">NIP (opsional)</label>
                    <input id="nip" type="text" name="nip" value="{{ old('nip') }}" maxlength="30" class="kanda-input font-mono @error('nip') border-rose-500 @enderror">
                    @error('nip')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="position" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Jabatan (opsional)</label>
                    <input id="position" type="text" name="position" value="{{ old('position') }}" maxlength="100" class="kanda-input @error('position') border-rose-500 @enderror">
                    @error('position')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="role" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Peran *</label>
                    <select id="role" name="role" required class="kanda-input @error('role') border-rose-500 @enderror">
                        <option value="staff" @selected(old('role', 'staff') === 'staff')>Staff (Pencatat Agenda)</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin (Pengelola Sistem)</option>
                    </select>
                    @error('role')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-end pb-1">
                    <label for="is_active" class="inline-flex items-center gap-2.5 min-h-[44px] text-sm font-medium text-ink-900 dark:text-slate-100">
                        <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="h-4 w-4 rounded border-slate-400 text-navy-800">
                        <span>Akun aktif (dapat login)</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-paper-border dark:border-[#273647]">
                <div>
                    <label for="password" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Password Awal *</label>
                    <input id="password" type="password" name="password" required minlength="8" class="kanda-input @error('password') border-rose-500 @enderror">
                    @error('password')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Konfirmasi Password *</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="kanda-input">
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-3">
                <a href="{{ route('admin.users.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-[6px] border border-paper-border text-sm font-semibold text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:text-slate-200">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center justify-center min-h-[44px] px-5 rounded-[6px] bg-accent-600 text-white text-sm font-semibold hover:bg-accent-700">
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
@endsection
