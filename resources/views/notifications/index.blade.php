@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-900 dark:text-slate-100">Notifikasi</h1>
                <p class="mt-1 text-sm text-ink-600 dark:text-slate-300">
                    Pengingat 30 menit sebelum agenda dimulai dan ringkasan agenda setiap pukul 07:30 WITA.
                </p>
            </div>

            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-white text-sm font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#16212E] dark:text-slate-100 dark:hover:bg-[#1E2C3C]"
                    >
                        <x-icon name="check" class="w-4 h-4" />
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        {{-- Pengaturan Web Push perangkat ini --}}
        <section
            class="kanda-card p-4 sm:p-5"
            x-data="pushToggle({
                publicKey: @js($vapidPublicKey),
                subscribeUrl: @js(route('push.subscribe')),
                unsubscribeUrl: @js(route('push.unsubscribe')),
            })"
            x-init="init()"
        >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-ink-900 dark:text-slate-100">Notifikasi di perangkat ini</h2>
                    <p class="mt-1 text-sm text-ink-600 dark:text-slate-300" x-show="state === 'on'">
                        Aktif. Pengingat akan muncul di perangkat ini walau aplikasi tidak dibuka.
                    </p>
                    <p class="mt-1 text-sm text-ink-600 dark:text-slate-300" x-show="state === 'off' || state === 'busy'">
                        Aktifkan agar pengingat muncul di HP atau komputer ini walau aplikasi tidak dibuka.
                    </p>
                    <p class="mt-1 text-sm text-rose-700 dark:text-rose-300" x-show="state === 'blocked'" x-cloak>
                        Izin notifikasi diblokir di browser. Ubah lewat pengaturan situs browser, lalu muat ulang halaman.
                    </p>
                    <p class="mt-1 text-sm text-ink-600 dark:text-slate-300" x-show="state === 'unsupported'" x-cloak>
                        Browser atau koneksi ini belum mendukung notifikasi push (butuh HTTPS; di iPhone, tambahkan aplikasi ke Layar Utama dahulu). Notifikasi tetap muncul di halaman ini.
                    </p>
                    <p class="mt-1 text-sm text-rose-700 dark:text-rose-300" x-show="message" x-text="message" x-cloak></p>
                </div>

                <div class="shrink-0">
                    <button
                        type="button"
                        x-show="state === 'off'"
                        @click="enable()"
                        class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-[6px] bg-navy-800 text-sm font-semibold text-white hover:bg-navy-900"
                    >
                        <x-icon name="bell" class="w-4 h-4" />
                        Aktifkan notifikasi
                    </button>
                    <button
                        type="button"
                        x-show="state === 'on'"
                        x-cloak
                        @click="disable()"
                        class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-[6px] border border-paper-border bg-white text-sm font-semibold text-ink-800 hover:bg-paper-subtle dark:border-[#334559] dark:bg-[#16212E] dark:text-slate-100 dark:hover:bg-[#1E2C3C]"
                    >
                        Matikan di perangkat ini
                    </button>
                </div>
            </div>
        </section>

        <section class="kanda-card divide-y divide-paper-border dark:divide-[#273647]" aria-label="Daftar notifikasi">
            @forelse ($notifications as $notification)
                @php($unread = is_null($notification->read_at))
                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full text-left px-4 sm:px-5 py-3.5 flex items-start gap-3 hover:bg-paper-subtle dark:hover:bg-[#1E2C3C]"
                    >
                        <span @class([
                            'mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full',
                            'bg-accent-600' => $unread,
                            'bg-transparent border border-paper-border dark:border-[#334559]' => ! $unread,
                        ])></span>
                        <span class="min-w-0 flex-1">
                            <span @class([
                                'block text-sm text-ink-900 dark:text-slate-100',
                                'font-bold' => $unread,
                                'font-medium' => ! $unread,
                            ])>{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                            <span class="mt-0.5 block whitespace-pre-line text-sm text-ink-600 dark:text-slate-300">{{ $notification->data['body'] ?? '' }}</span>
                            <span class="mt-1 block text-xs text-ink-500 dark:text-slate-400">
                                {{ $notification->created_at->timezone('Asia/Makassar')->translatedFormat('d M Y, H:i') }} WITA
                            </span>
                        </span>
                    </button>
                </form>
            @empty
                <div class="px-5 py-10 text-center text-sm text-ink-600 dark:text-slate-300">
                    Belum ada notifikasi.
                </div>
            @endforelse
        </section>

        {{ $notifications->links() }}
    </div>
@endsection
