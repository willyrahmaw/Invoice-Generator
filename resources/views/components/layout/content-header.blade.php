@props([
    'title',
    'breadcrumbs' => [],
])

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-6">
    <h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] tracking-tight">{{ $title }}</h1>

    @if (count($breadcrumbs) > 0)
        <nav aria-label="Breadcrumb" class="text-xs text-slate-500 flex items-center gap-1.5">
            @foreach ($breadcrumbs as $item)
                @if (! $loop->first)
                    <span>/</span>
                @endif
                @if (! empty($item['url']) && ! $loop->last)
                    <a href="{{ $item['url'] }}" class="hover:text-[#0F172A] transition-colors">{{ $item['label'] }}</a>
                @else
                    <span class="{{ $loop->last ? 'text-[#0F172A] font-medium' : '' }}">{{ $item['label'] }}</span>
                @endif
            @endforeach
        </nav>
    @endif
</div>
