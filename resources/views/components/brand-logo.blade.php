@props(['compact' => false, 'light' => false])

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <img
        src="{{ asset('images/logo-kanda.png') }}"
        alt="Logo KANDA BPVP Kendari"
        width="36"
        height="36"
        fetchpriority="high"
        class="h-9 w-9 shrink-0 rounded-full bg-white/90 p-0.5 object-contain shadow-xs ring-1 ring-white/40"
    >
    @unless ($compact)
        <span class="flex flex-col leading-tight">
            <span @class([
                'text-base font-bold tracking-tight',
                'text-white' => $light,
                'text-ink-900 dark:text-slate-100' => ! $light,
            ])>KANDA</span>
            <span @class([
                'text-[11px] font-medium',
                'text-white/80' => $light,
                'text-ink-500 dark:text-slate-400' => ! $light,
            ])>BPVP Kendari</span>
        </span>
    @endunless
</div>
