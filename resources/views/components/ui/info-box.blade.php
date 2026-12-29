@props([
    'label',
    'value',
    'sublabel' => null,
    'tone' => 'navy',
    'href' => null,
])

@php
    $cardBg = match ($tone) {
        'emerald' => 'bg-emerald-600 border-emerald-700/40',
        'amber' => 'bg-amber-600 border-amber-700/40',
        'rose' => 'bg-rose-600 border-rose-700/40',
        default => 'bg-[#1D4ED8] border-[#1E40AF]/40',
    };

    $baseClass = 'relative flex flex-col justify-between rounded-[12px] border text-white shadow-[0_1px_3px_rgba(15,23,42,0.08)] overflow-hidden transition-all duration-200 ' . $cardBg;
    $interactiveClass = $href ? ' hover:-translate-y-0.5 hover:shadow-md cursor-pointer group' : '';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClass . $interactiveClass]) }}>
        <div class="relative p-4 sm:p-5 flex-1">
            <div class="relative z-10 pr-12">
                <p class="text-xl sm:text-2xl font-extrabold tracking-tight tabular-nums leading-tight truncate">{{ $value }}</p>
                <p class="text-sm font-medium text-white/95 mt-1 truncate">{{ $label }}</p>
                @if ($sublabel)
                    <p class="text-xs text-white/80 tabular-nums mt-0.5 truncate">{{ $sublabel }}</p>
                @endif
            </div>

            @isset($icon)
                <div class="pointer-events-none absolute right-3 bottom-2 text-white/20 [&>svg]:w-16 [&>svg]:h-16 transition-transform duration-300 group-hover:scale-110">
                    {{ $icon }}
                </div>
            @endisset
        </div>

        <div class="relative z-10 bg-black/15 group-hover:bg-black/25 px-4 py-2 text-xs font-medium text-white/95 flex items-center justify-between transition-colors">
            <span>Lihat selengkapnya</span>
            <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
        </div>
    </a>
@else
    <div {{ $attributes->merge(['class' => $baseClass]) }}>
        <div class="relative p-4 sm:p-5 flex-1">
            <div class="relative z-10 pr-12">
                <p class="text-xl sm:text-2xl font-extrabold tracking-tight tabular-nums leading-tight truncate">{{ $value }}</p>
                <p class="text-sm font-medium text-white/95 mt-1 truncate">{{ $label }}</p>
                @if ($sublabel)
                    <p class="text-xs text-white/80 tabular-nums mt-0.5 truncate">{{ $sublabel }}</p>
                @endif
            </div>

            @isset($icon)
                <div class="pointer-events-none absolute right-3 bottom-2 text-white/20 [&>svg]:w-16 [&>svg]:h-16">
                    {{ $icon }}
                </div>
            @endisset
        </div>

        <div class="relative z-10 bg-black/10 px-4 py-2 text-xs font-medium text-white/80 flex items-center justify-between">
            <span>Ringkasan data</span>
        </div>
    </div>
@endif
