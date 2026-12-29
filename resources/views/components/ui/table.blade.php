@props([])

<div>
    <div class="hidden md:block overflow-x-auto">
        <table {{ $attributes->merge(['class' => 'w-full text-left border-collapse']) }}>
            @isset($head)
                <thead>
                    <tr class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-600 bg-slate-50/70">
                        {{ $head }}
                    </tr>
                </thead>
            @endisset
            <tbody class="divide-y divide-slate-200/80 text-sm text-slate-700">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($mobile)
        <div class="md:hidden divide-y divide-slate-200/80">
            {{ $mobile }}
        </div>
    @endisset
</div>
