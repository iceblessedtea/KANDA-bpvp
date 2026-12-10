@extends('layouts.app')

@section('title', 'Memproses Agenda AI')

@section('content')
    <div
        class="max-w-xl mx-auto py-8"
        x-data="{
            status: @js($aiRequest->status),
            error: @js($aiRequest->error),
            timer: null,
            init() {
                if (this.status === 'pending' || this.status === 'processing') {
                    this.poll();
                }
            },
            async poll() {
                try {
                    const res = await fetch(@js(route('agendas.ai.status', $aiRequest)), {
                        headers: { Accept: 'application/json' },
                    });
                    if (!res.ok) throw new Error('Gagal memeriksa status.');
                    const data = await res.json();
                    this.status = data.status;
                    this.error = data.error;

                    if (data.status === 'done' && data.redirect_url) {
                        window.location.href = data.redirect_url;
                        return;
                    }
                    if (data.status === 'pending' || data.status === 'processing') {
                        this.timer = setTimeout(() => this.poll(), 2000);
                    }
                } catch (e) {
                    this.timer = setTimeout(() => this.poll(), 4000);
                }
            }
        }"
    >
        <div class="kanda-card kanda-card-ruled p-6 sm:p-8 text-center space-y-4">
            <template x-if="status === 'pending' || status === 'processing'">
                <div class="space-y-4">
                    <div class="mx-auto h-11 w-11 rounded-full border-4 border-paper-border border-t-navy-800 animate-spin dark:border-[#334559] dark:border-t-[#8BBCE8]"></div>
                    <h1 class="text-lg font-bold text-ink-900 dark:text-slate-100">
                        Sedang memproses bahan dengan AI...
                    </h1>
                    <p class="text-sm text-ink-600 dark:text-slate-300">
                        AI sedang membaca teks, gambar, atau rekaman suara lalu menyusun draf agenda. Anda akan diarahkan otomatis begitu selesai.
                    </p>
                </div>
            </template>

            <template x-if="status === 'failed'">
                <div class="space-y-4">
                    <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300">
                        <x-icon name="alert" class="w-6 h-6" />
                    </div>
                    <h1 class="text-lg font-bold text-ink-900 dark:text-slate-100">
                        Gagal memproses agenda
                    </h1>
                    <p class="text-sm text-rose-700 dark:text-rose-300" x-text="error || 'Terjadi kesalahan yang tidak diketahui.'"></p>
                    <div class="flex flex-wrap justify-center gap-3 pt-2">
                        <a
                            href="{{ route('agendas.ai.create') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-[6px] bg-navy-800 text-sm font-semibold text-white hover:bg-navy-900"
                        >
                            Coba Lagi
                        </a>
                        <a
                            href="{{ route('agendas.create') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-white text-sm font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#16212E] dark:text-slate-100"
                        >
                            Input Manual
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </div>
@endsection
