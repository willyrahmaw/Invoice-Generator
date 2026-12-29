<div
    x-data="{
        toasts: [],
        add(detail) {
            const payload = Array.isArray(detail) ? (detail[0] || {}) : (detail || {});
            const id = Date.now() + Math.random();
            this.toasts.push({
                id,
                type: payload.type || 'success',
                message: payload.message || '',
            });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail)"
    @if (session()->has('toast'))
        x-init="add(@js(session('toast')))"
    @endif
    class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 w-full max-w-sm pointer-events-none px-4 sm:px-0"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition
            class="pointer-events-auto flex items-start gap-3 p-4 rounded-[12px] border bg-white shadow-md"
            :class="{
                'border-emerald-200': toast.type === 'success',
                'border-rose-200': toast.type === 'error',
                'border-amber-200': toast.type === 'warning',
            }"
        >
            <div
                class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0"
                :class="{
                    'bg-emerald-600': toast.type === 'success',
                    'bg-rose-600': toast.type === 'error',
                    'bg-amber-600': toast.type === 'warning',
                }"
            ></div>
            <p class="text-sm text-[#0F172A] flex-1" x-text="toast.message"></p>
            <button
                type="button"
                @click="remove(toast.id)"
                class="text-slate-400 hover:text-slate-700 focus:outline-none"
                aria-label="Tutup notifikasi"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </template>
</div>
