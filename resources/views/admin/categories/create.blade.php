@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
    <div class="space-y-5 max-w-xl">
        <div>
            <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-600 hover:text-navy-800 dark:text-slate-300 dark:hover:text-[#8BBCE8]">
                <x-icon name="chevron-left" class="w-4 h-4" />
                <span>Kembali ke Master Kategori</span>
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">Tambah Kategori Baru</h1>
        </div>

        <form method="POST" action="{{ route('admin.categories.store') }}" class="kanda-card kanda-card-ruled p-5 sm:p-6 space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Nama Kategori *</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Contoh: Rapat Koordinasi Eksternal" class="kanda-input @error('name') border-rose-500 @enderror">
                @error('name')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="form_type" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Tipe Formulir Dinamis *</label>
                <select id="form_type" name="form_type" required class="kanda-input @error('form_type') border-rose-500 @enderror">
                    @foreach (\App\Models\Category::FORM_TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(old('form_type') === $key)>{{ $label }} ({{ $key }})</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-ink-500 dark:text-slate-400">Tipe formulir menentukan kolom detail yang tampil saat staf memilih kategori ini dan tidak dapat diubah setelah dibuat.</p>
                @error('form_type')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="color" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Warna Badge *</label>
                    <select id="color" name="color" required class="kanda-input @error('color') border-rose-500 @enderror">
                        @foreach (\App\Models\Category::COLOR_OPTIONS as $key => $label)
                            <option value="{{ $key }}" @selected(old('color', 'blue') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('color')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="sort_order" class="block text-sm font-semibold text-ink-900 dark:text-slate-100 mb-1.5">Urutan Tampil *</label>
                    <input id="sort_order" type="number" name="sort_order" value="{{ old('sort_order', $nextOrder) }}" min="0" max="999" required class="kanda-input font-mono @error('sort_order') border-rose-500 @enderror">
                    @error('sort_order')<p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="is_active" class="inline-flex items-center gap-2.5 min-h-[44px] text-sm font-medium text-ink-900 dark:text-slate-100">
                    <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="h-4 w-4 rounded border-slate-400 text-navy-800">
                    <span>Aktif (tampil pada formulir tambah agenda)</span>
                </label>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-3">
                <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-[6px] border border-paper-border text-sm font-semibold text-ink-700 hover:bg-paper-subtle dark:border-[#334559] dark:text-slate-200">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center justify-center min-h-[44px] px-5 rounded-[6px] bg-accent-600 text-white text-sm font-semibold hover:bg-accent-700">
                    Simpan Kategori
                </button>
            </div>
        </form>
    </div>
@endsection
