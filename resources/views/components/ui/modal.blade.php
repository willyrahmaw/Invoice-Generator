@props([
    'name',
    'title' => '',
    'maxWidth' => 'md',
])

@php
    $widths = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        default => 'max-w-md',
    };
@endphp

<div
    x-data="{
        open: false,
        cocok(detail) {
            const target = Array.isArray(detail) ? detail[0] : (detail?.name ?? detail);
            return target === @js($name);
        }
    }"
    x-on:open-modal.window="if (cocok($event.detail)) open = true"
    x-on:close-modal.window="if (cocok($event.detail)) open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition.opacity.duration.150ms
        @click.outside="open = false"
        class="w-full {{ $widths }} bg-white rounded-[12px] border border-slate-200 shadow-lg overflow-hidden"
    >
        @if ($title)
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-[#0F172A]">{{ $title }}</h3>
                <button
                    type="button"
                    @click="open = false"
                    class="p-1 rounded-lg text-slate-500 hover:text-[#0F172A] hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0F172A]"
                    aria-label="Tutup"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        <div class="p-5">
            {{ $slot }}
        </div>
    </div>
</div>
