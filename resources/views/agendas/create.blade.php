@extends('layouts.app')

@section('title', 'Tambah Agenda')

@section('content')
    <div class="space-y-5">
        <div>
            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-600 hover:text-navy-800 dark:text-slate-300 dark:hover:text-[#8BBCE8]"
            >
                <x-icon name="chevron-left" class="w-4 h-4" />
                <span>Kembali ke Dashboard Harian</span>
            </a>
            <div class="mt-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">
                        Tambah Agenda Baru
                    </h1>
                    <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                        Isi informasi umum, detail sesuai kategori, dan lampirkan foto dokumentasi bila ada.
                    </p>
                </div>
                <a
                    href="{{ route('agendas.ai.create') }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-[6px] bg-navy-800 text-sm font-semibold text-white hover:bg-navy-900 shrink-0 dark:bg-[#1E4D76] dark:hover:bg-[#255D8E]"
                >
                    <x-icon name="sparkles" class="w-4 h-4" />
                    <span>Buat dengan AI</span>
                </a>
            </div>
        </div>

        @include('agendas._form')
    </div>
@endsection
