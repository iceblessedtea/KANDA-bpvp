@extends('layouts.app')

@section('title', 'Edit Agenda')

@section('content')
    <div class="space-y-5">
        <div>
            <a
                href="{{ route('agendas.show', $agenda) }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-600 hover:text-navy-800 dark:text-slate-300 dark:hover:text-[#8BBCE8]"
            >
                <x-icon name="chevron-left" class="w-4 h-4" />
                <span>Kembali ke Detail Agenda</span>
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">
                Ubah Agenda
            </h1>
            <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                Perbarui detail kegiatan. Foto lama tidak akan berubah watermark-nya; Anda dapat menambah foto baru atau menghapus foto di halaman detail.
            </p>
        </div>

        @include('agendas._form', ['agenda' => $agenda])
    </div>
@endsection
