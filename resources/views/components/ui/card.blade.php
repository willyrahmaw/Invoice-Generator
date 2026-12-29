@props([
    'title' => null,
    'subtitle' => null,
    'collapsible' => false,
    'maximizable' => false,
    'padding' => true,
])

<div
    x-data="{ collapsed: false, maximized: false }"
    :class="maximized ? 'fixed inset-4 z-50 flex flex-col shadow-2xl' : 'relative'"
    {{ $attributes->merge(['class' => 'bg-white rounded-[10px] border border-slate-200/90 border-t-[3px] border-t-[#1D4ED8] shadow-[0_1px_3px_rgba(15,23,42,0.06)] overflow-hidden']) }}
>
    @if ($title || isset($actions) || $collapsible || $maximizable)
        <div class="px-5 py-3.5 border-b border-slate-200/80 flex items-center justify-between gap-3 bg-white">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold text-[#0F172A] truncate">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $subtitle }}</p>
                @endif
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                {{ $actions ?? '' }}

                @if ($collapsible)
                    <button
                        type="button"
                        @click="collapsed = !collapsed"
                        :aria-expanded="!collapsed"
                        title="Ciutkan atau bentangkan"
                        class="p-1.5 rounded-md text-slate-400 hover:text-[#0F172A] hover:bg-slate-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1D4ED8]"
                    >
                        <svg x-show="!collapsed" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" />
                        </svg>
                        <svg x-show="collapsed" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                    </button>
                @endif

                @if ($maximizable)
                    <button
                        type="button"
                        @click="maximized = !maximized"
                        title="Perbesar atau kembalikan"
                        class="p-1.5 rounded-md text-slate-400 hover:text-[#0F172A] hover:bg-slate-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1D4ED8]"
                    >
                        <svg x-show="!maximized" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                        </svg>
                        <svg x-show="maximized" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>
        </div>
    @endif

    <div
        x-show="!collapsed"
        x-collapse
        :class="[maximized ? 'flex-1 overflow-auto' : '', @js($padding) ? 'p-5' : '']"
    >
        {{ $slot }}
    </div>

    @isset($footer)
        <div x-show="!collapsed" class="px-5 py-3 bg-slate-50/80 border-t border-slate-200/80 text-xs text-slate-600">
            {{ $footer }}
        </div>
    @endisset
</div>
