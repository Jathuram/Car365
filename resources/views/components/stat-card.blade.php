@props(['label', 'value', 'subtitle' => null, 'badge' => null, 'badgeTone' => 'emerald', 'variant' => 'default', 'color' => null, 'href' => null])
@php
    $isFeatured = $variant === 'primary';
    $cardClass = $isFeatured
        ? 'kpi-featured text-white hover:brightness-[1.05]'
        : 'bg-white text-[#181D23] border border-[#E5E7EB] hover:border-[#D1D5DB] shadow-[0_1px_3px_rgba(24,29,35,0.03)]';
    $labelClass = $isFeatured ? 'text-slate-300' : 'text-[#475467]';
    $valueClass = $isFeatured ? 'text-white' : ($color === 'rose' ? 'text-[#DC2626]' : 'text-[#181D23]');
    $subClass = $isFeatured ? 'text-slate-400' : 'text-[#667085]';
    $iconWrapClass = $isFeatured
        ? 'bg-white/10 text-white'
        : match ($color) {
            'emerald' => 'bg-[#ECFDF5] text-[#059669]',
            'blue' => 'bg-[#EFF6FF] text-[#2563EB]',
            'rose' => 'bg-[#FEF2F2] text-[#DC2626]',
            default => 'bg-[#F4F5F7] text-[#343D48]',
        };
    $badgeClass = $isFeatured
        ? ($badgeTone === 'rose' ? 'bg-white/15 text-rose-200' : 'bg-white/15 text-emerald-300')
        : ($badgeTone === 'rose' ? 'bg-[#FEF2F2] text-[#DC2626]' : 'bg-[#ECFDF5] text-[#059669]');
@endphp
<{{ $href ? 'a' : 'div' }} @if($href) href="{{ $href }}" @endif class="rounded-[12px] p-5 transition {{ $cardClass }} flex flex-col justify-between gap-2.5 min-w-0 relative overflow-hidden">
    @if($isFeatured)
        <svg class="pointer-events-none absolute -right-4 -bottom-4 h-28 w-44 opacity-[0.09]" viewBox="0 0 220 120" fill="none">
            <path d="M10 95C50 40 90 110 135 55C165 18 195 48 215 18" stroke="white" stroke-width="24" stroke-linecap="round"/>
        </svg>
    @endif
    <div class="relative flex items-start justify-between gap-3">
        <p class="text-[13px] font-medium {{ $labelClass }} leading-snug">{{ $label }}</p>
        @if(isset($icon))
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] {{ $iconWrapClass }}">
                {{ $icon }}
            </div>
        @endif
    </div>
    <div class="relative flex items-baseline gap-2 flex-wrap">
        <p class="text-[26px] font-bold tracking-tight leading-none tabular-nums {{ $valueClass }} whitespace-nowrap">{{ $value }}</p>
        @if($badge)
            <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">{{ $badge }}</span>
        @endif
    </div>
    @if($subtitle)
        <p class="relative text-[12px] {{ $subClass }} leading-snug">{{ $subtitle }}</p>
    @endif
</{{ $href ? 'a' : 'div' }}>
