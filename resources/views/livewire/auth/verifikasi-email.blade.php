<div>
    <h2 class="text-lg font-bold text-[#0F172A] mb-1">Verifikasi Email Anda</h2>
    <p class="text-sm text-slate-600 mb-5">
        Kami telah mengirimkan tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Silakan buka email tersebut dan klik tautan verifikasi sebelum melanjutkan.
    </p>

    @if ($terkirim)
        <div class="mb-4 p-3 rounded-[10px] bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
            Tautan verifikasi baru sudah dikirim. Periksa kotak masuk atau folder spam Anda.
        </div>
    @endif

    <div class="space-y-3">
        <x-ui.button type="button" class="w-full" wire:click="kirimUlang" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="kirimUlang">Kirim Ulang Email Verifikasi</span>
            <span wire:loading wire:target="kirimUlang">Mengirim...</span>
        </x-ui.button>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" class="w-full">
                Keluar
            </x-ui.button>
        </form>
    </div>
</div>
