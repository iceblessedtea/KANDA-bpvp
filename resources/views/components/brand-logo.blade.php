@props(['compact' => false])

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <img
        src="{{ asset('images/logo-kanda.png') }}"
        alt="Logo KANDA BPVP Kendari"
        width="36"
        height="36"
        fetchpriority="high"
        class="h-9 w-9 shrink-0 rounded-[8px] object-contain dark:ring-1 dark:ring-slate-600/60"
    >
    @unless ($compact)
        <span class="flex flex-col leading-tight">
            <span class="text-base font-bold tracking-tight text-ink-900 dark:text-slate-100">KANDA</span>
            <span class="text-[11px] font-medium text-ink-500 dark:text-slate-400">BPVP Kendari</span>
        </span>
    @endunless
</div>
