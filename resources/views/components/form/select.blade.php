@props([
    'label' => null,
    'name' => null,
    'error' => null,
    'compact' => false,
    'placeholder' => 'Cari pilihan...',
])

@php
    $id = $attributes->get('id') ?? $name;
    $errorMessage = $error ?? ($name ? $errors->first($name) : null);
    $triggerSize = $compact ? 'px-3 py-1.5 text-xs' : 'px-3.5 py-2.5 text-sm';
@endphp

<div class="space-y-1.5" x-data="searchableSelect()" @click.outside="close()" @keydown.escape.window="close()">
    @if ($label)
        <label @if($id) for="{{ $id }}" @endif class="block text-sm font-medium text-[#0F172A]">
            {{ $label }}
        </label>
    @endif

    <!-- Native select tetap dipertahankan untuk wire:model / x-on:change / validasi -->
    <select
        x-ref="native"
        @if($id) id="{{ $id }}" @endif
        @if($name) name="{{ $name }}" @endif
        tabindex="-1"
        aria-hidden="true"
        {{ $attributes->merge([
            'class' => 'sr-only',
        ]) }}
    >
        {{ $slot }}
    </select>

    <!-- Custom Searchable Dropdown UI -->
    <div class="relative">
        <button
            type="button"
            @click="toggle()"
            :aria-expanded="open.toString()"
            aria-haspopup="listbox"
            class="w-full flex items-center justify-between gap-2 rounded-[10px] border bg-white text-left text-[#0F172A] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1D4ED8]/25 focus:border-[#1D4ED8] transition-colors cursor-pointer {{ $triggerSize }} {{ $errorMessage ? 'border-rose-500' : 'border-slate-300 hover:border-slate-400' }}"
        >
            <span class="truncate" x-text="selectedLabel"></span>
            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute z-50 mt-1.5 w-full min-w-[210px] rounded-[12px] border border-slate-200 bg-white shadow-lg overflow-hidden"
        >
            <div class="p-2 border-b border-slate-100 bg-slate-50/70">
                <div class="relative">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        type="text"
                        x-ref="searchInput"
                        x-model="search"
                        @keydown.arrow-down.prevent="moveHighlight(1)"
                        @keydown.arrow-up.prevent="moveHighlight(-1)"
                        @keydown.enter.prevent="selectHighlighted()"
                        placeholder="{{ $placeholder }}"
                        class="w-full rounded-[8px] border border-slate-300 bg-white pl-8 pr-2.5 py-1.5 text-xs text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8]"
                    >
                </div>
            </div>

            <ul role="listbox" class="max-h-56 overflow-y-auto py-1 text-xs sm:text-sm">
                <template x-for="(opt, idx) in filteredOptions" :key="opt.value + '-' + idx">
                    <li
                        role="option"
                        :aria-selected="(opt.value === selectedValue).toString()"
                        @click="selectOption(opt)"
                        @mouseenter="highlightedIndex = idx"
                        :class="{
                            'bg-[#EFF6FF] text-[#1D4ED8] font-semibold': opt.value === selectedValue,
                            'bg-slate-100 text-[#0F172A]': idx === highlightedIndex && opt.value !== selectedValue,
                            'text-slate-700': opt.value !== selectedValue && idx !== highlightedIndex,
                            'opacity-50 cursor-not-allowed': opt.disabled,
                            'cursor-pointer': !opt.disabled
                        }"
                        class="px-3 py-2 flex items-center justify-between gap-2 transition-colors"
                    >
                        <span class="truncate" x-text="opt.label"></span>
                        <svg x-show="opt.value === selectedValue" class="w-4 h-4 text-[#1D4ED8] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </li>
                </template>
                <li x-show="filteredOptions.length === 0" class="px-3 py-3 text-center text-xs text-slate-500">
                    Tidak ada hasil cocok
                </li>
            </ul>
        </div>
    </div>

    @if ($errorMessage)
        <p class="text-xs text-rose-600">{{ $errorMessage }}</p>
    @endif
</div>
