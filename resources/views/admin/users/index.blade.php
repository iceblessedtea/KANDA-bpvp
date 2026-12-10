@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
    <div
        class="space-y-5"
        x-data="{
            resetModalOpen: false,
            resetUserId: null,
            resetUserName: '',
            resetAction: '',
            lastTrigger: null,
            openResetModal(el, id, name, actionUrl) {
                this.lastTrigger = el;
                this.resetUserId = id;
                this.resetUserName = name;
                this.resetAction = actionUrl;
                this.resetModalOpen = true;
                this.$nextTick(() => this.$refs.resetPasswordInput?.focus());
            },
            closeResetModal() {
                this.resetModalOpen = false;
                this.$nextTick(() => this.lastTrigger?.focus());
            }
        }"
        @keydown.escape.window="if (resetModalOpen) closeResetModal()"
    >
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">
                    Manajemen Pengguna
                </h1>
                <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                    Kelola akun pegawai BPVP Kendari. Pengguna tidak dihapus permanen agar riwayat agenda tetap utuh.
                </p>
            </div>

            <a
                href="{{ route('admin.users.create') }}"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] bg-accent-600 text-white text-sm font-semibold hover:bg-accent-700"
            >
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Pengguna</span>
            </a>
        </div>

        @if ($errors->has('password'))
            <div role="alert" class="rounded-[8px] border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-950 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-100">
                Gagal mereset password: {{ $errors->first('password') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.users.index') }}" class="kanda-card p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label for="user-search" class="block text-xs font-semibold text-ink-600 dark:text-slate-300 mb-1">Cari Nama, Email, NIP, atau Jabatan</label>
                <input id="user-search" type="search" name="q" value="{{ $search }}" placeholder="Ketik kata kunci..." class="kanda-input">
            </div>
            <div class="sm:col-span-3">
                <label for="user-role" class="block text-xs font-semibold text-ink-600 dark:text-slate-300 mb-1">Peran</label>
                <select id="user-role" name="role" class="kanda-input">
                    <option value="">Semua peran</option>
                    <option value="admin" @selected($role === 'admin')>Admin</option>
                    <option value="staff" @selected($role === 'staff')>Staff</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="user-status" class="block text-xs font-semibold text-ink-600 dark:text-slate-300 mb-1">Status</label>
                <select id="user-status" name="status" class="kanda-input">
                    <option value="">Semua status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 min-h-[44px] px-4 rounded-[6px] bg-navy-800 text-white text-sm font-semibold hover:bg-navy-900 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E]">
                    Filter
                </button>
                @if ($search !== '' || $role !== '' || $status !== '')
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 rounded-[6px] border border-paper-border text-sm text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:text-slate-300">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($users->isEmpty())
            <section class="kanda-card p-8 text-center">
                <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">Tidak ada pengguna ditemukan</h2>
                <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">Ubah kata kunci pencarian atau reset filter untuk melihat seluruh akun.</p>
            </section>
        @else
            <section class="kanda-card kanda-card-ruled overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead class="bg-paper-subtle text-xs font-semibold text-ink-700 dark:bg-[#1E2C3C] dark:text-slate-300">
                            <tr>
                                <th class="px-4 py-3">Pegawai</th>
                                <th class="px-4 py-3">NIP &amp; Jabatan</th>
                                <th class="px-4 py-3">Peran</th>
                                <th class="px-4 py-3 text-right">Agenda</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-paper-border dark:divide-[#273647]">
                            @foreach ($users as $u)
                                @php $isSelf = $u->id === auth()->id(); @endphp
                                <tr class="bg-white dark:bg-[#16212E] align-middle">
                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold text-ink-900 dark:text-slate-100">
                                            {{ $u->name }}
                                            @if ($isSelf)
                                                <span class="ml-1 text-xs font-medium text-accent-700 dark:text-[#E0863B]">(Anda)</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-ink-600 dark:text-slate-400">{{ $u->email }}</p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-mono text-xs text-ink-800 dark:text-slate-200">{{ $u->nip ?: '-' }}</p>
                                        <p class="text-xs text-ink-600 dark:text-slate-400">{{ $u->position ?: '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span @class([
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold',
                                            'bg-sky-100 text-sky-950 border-sky-200 dark:bg-sky-950/70 dark:text-sky-200 dark:border-sky-800' => $u->isAdmin(),
                                            'bg-paper-subtle text-ink-700 border-paper-border dark:bg-[#1E2C3C] dark:text-slate-300 dark:border-[#334559]' => ! $u->isAdmin(),
                                        ])>
                                            {{ $u->isAdmin() ? 'Admin' : 'Staff' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-right font-mono text-ink-800 dark:text-slate-200 whitespace-nowrap">
                                        {{ $u->agendas_count }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if ($u->is_active)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-900 border border-emerald-200 text-xs font-semibold dark:bg-emerald-950/70 dark:text-emerald-200 dark:border-emerald-800">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-900 border border-rose-200 text-xs font-semibold dark:bg-rose-950/70 dark:text-rose-200 dark:border-rose-800">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a
                                                href="{{ route('admin.users.edit', $u) }}"
                                                class="inline-flex items-center min-h-[36px] px-2.5 rounded-[5px] border border-paper-border text-xs font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                                            >
                                                Edit
                                            </a>
                                            <button
                                                type="button"
                                                @click="openResetModal($el, {{ $u->id }}, @js($u->name), @js(route('admin.users.reset-password', $u)))"
                                                class="inline-flex items-center min-h-[36px] px-2.5 rounded-[5px] border border-paper-border text-xs font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                                            >
                                                Reset Password
                                            </button>
                                            @unless ($isSelf)
                                                <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        @class([
                                                            'inline-flex items-center min-h-[36px] px-2.5 rounded-[5px] border text-xs font-semibold',
                                                            'border-rose-200 text-rose-800 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/60' => $u->is_active,
                                                            'border-emerald-200 text-emerald-800 hover:bg-emerald-50 dark:border-emerald-900 dark:text-emerald-300 dark:hover:bg-emerald-950/60' => ! $u->is_active,
                                                        ])
                                                    >
                                                        {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($users->hasPages())
                <div class="pt-1">{{ $users->links() }}</div>
            @endif
        @endif

        {{-- Reset Password Modal --}}
        <div
            x-show="resetModalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="reset-password-modal-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div class="fixed inset-0 bg-slate-950/60" @click="closeResetModal()" aria-hidden="true"></div>
            <div class="relative z-10 w-full max-w-md kanda-card p-6 shadow-xl space-y-4">
                <h2 id="reset-password-modal-title" class="text-lg font-bold text-ink-900 dark:text-slate-100">
                    Reset Password Pengguna
                </h2>
                <p class="text-sm text-ink-600 dark:text-slate-300">
                    Tetapkan password baru untuk <strong class="font-semibold text-ink-900 dark:text-slate-100" x-text="resetUserName"></strong>.
                </p>

                <form method="POST" :action="resetAction" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="reset_password_input" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1">
                            Password Baru (min. 8 karakter)
                        </label>
                        <input
                            id="reset_password_input"
                            x-ref="resetPasswordInput"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            class="kanda-input"
                        >
                    </div>

                    <div>
                        <label for="reset_password_confirmation" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1">
                            Konfirmasi Password Baru
                        </label>
                        <input
                            id="reset_password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            minlength="8"
                            class="kanda-input"
                        >
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="closeResetModal()"
                            class="min-h-[44px] px-4 rounded-[6px] border border-paper-border text-sm font-semibold text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:text-slate-200"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="min-h-[44px] px-4 rounded-[6px] bg-navy-800 text-white text-sm font-semibold hover:bg-navy-900 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E]"
                        >
                            Simpan Password Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
