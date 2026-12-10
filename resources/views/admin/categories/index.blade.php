@extends('layouts.app')

@section('title', 'Master Kategori')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">
                    Master Kategori Kegiatan
                </h1>
                <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                    Atur label kategori, warna badge, urutan tampil, dan status aktif. Tipe formulir dikunci pada Rapat, Tamu Perusahaan, atau Kegiatan Lainnya.
                </p>
            </div>

            <a
                href="{{ route('admin.categories.create') }}"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] bg-accent-600 text-white text-sm font-semibold hover:bg-accent-700"
            >
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Kategori</span>
            </a>
        </div>

        <section class="kanda-card kanda-card-ruled overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-paper-subtle text-xs font-semibold text-ink-700 dark:bg-[#1E2C3C] dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-3">Urutan</th>
                            <th class="px-4 py-3">Nama Kategori</th>
                            <th class="px-4 py-3">Tipe Formulir</th>
                            <th class="px-4 py-3 text-right">Dipakai Agenda</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-paper-border dark:divide-[#273647]">
                        @forelse ($categories as $category)
                            <tr class="bg-white dark:bg-[#16212E] align-middle">
                                <td class="px-4 py-3.5 font-mono text-ink-700 dark:text-slate-300">{{ $category->sort_order }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center px-3 py-0.5 rounded-full border text-xs font-semibold {{ $category->badgeClasses() }}">
                                        {{ $category->name }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-ink-800 dark:text-slate-200">
                                    <span class="font-medium">{{ $category->formTypeLabel() }}</span>
                                    <span class="block font-mono text-[11px] text-ink-500 dark:text-slate-400">{{ $category->form_type }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-ink-800 dark:text-slate-200">
                                    {{ $category->agendas_count }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if ($category->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-900 border border-emerald-200 text-xs font-semibold dark:bg-emerald-950/70 dark:text-emerald-200 dark:border-emerald-800">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-800 border border-slate-300 text-xs font-semibold dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a
                                            href="{{ route('admin.categories.edit', $category) }}"
                                            class="inline-flex items-center min-h-[36px] px-3 rounded-[5px] border border-paper-border text-xs font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:text-slate-200 dark:hover:bg-[#1E2C3C]"
                                        >
                                            Edit
                                        </a>

                                        @if ($category->agendas_count === 0)
                                            <form
                                                method="POST"
                                                action="{{ route('admin.categories.destroy', $category) }}"
                                                onsubmit="return confirm('Hapus kategori {{ $category->name }}?')"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center min-h-[36px] px-3 rounded-[5px] border border-rose-200 text-xs font-semibold text-rose-800 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/60"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        @else
                                            <button
                                                type="button"
                                                disabled
                                                title="Sudah dipakai pada agenda; nonaktifkan melalui tombol Edit"
                                                class="inline-flex items-center min-h-[36px] px-3 rounded-[5px] border border-paper-border text-xs font-medium text-ink-500 opacity-60 dark:border-[#334559] dark:text-slate-500"
                                            >
                                                Dipakai
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-ink-600 dark:text-slate-300">
                                    Belum ada kategori kegiatan terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
