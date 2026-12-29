@props([
    'label' => null,
    'name' => null,
    'error' => null,
])

@php
    $id = $attributes->get('id') ?? $name;
    $errorMessage = $error ?? ($name ? $errors->first($name) : null);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label @if($id) for="{{ $id }}" @endif class="block text-sm font-medium text-[#0F172A]">
            {{ $label }}
        </label>
    @endif

    <textarea
        @if($id) id="{{ $id }}" @endif
        @if($name) name="{{ $name }}" @endif
        {{ $attributes->merge([
            'rows' => 3,
            'class' => 'w-full rounded-[10px] border bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8] transition-colors ' . ($errorMessage ? 'border-rose-500' : 'border-slate-300'),
        ]) }}
    >{{ $slot }}</textarea>

    @if ($errorMessage)
        <p class="text-xs text-rose-600">{{ $errorMessage }}</p>
    @endif
</div>
