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
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">
                Tambah Agenda Baru
            </h1>
            <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                Isi informasi umum, detail sesuai kategori, dan lampirkan foto dokumentasi bila ada.
            </p>
        </div>

        @include('agendas._form')
    </div>
@endsection
