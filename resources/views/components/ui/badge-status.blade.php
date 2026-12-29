@props([
    'tone' => 'slate',
    'label' => '',
])

@php
    $classes = match ($tone) {
        'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'amber' => 'bg-amber-50 text-amber-800 border-amber-200',
        'rose' => 'bg-rose-50 text-rose-800 border-rose-200',
        'zinc' => 'bg-zinc-100 text-zinc-700 border-zinc-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {$classes}"]) }}>
    {{ $label ?: $slot }}
</span>
