<div>
    <h2 class="text-lg font-bold text-[#0F172A] mb-1">Lupa Kata Sandi</h2>
    <p class="text-sm text-slate-600 mb-6">Masukkan email akun Anda untuk menerima kode OTP (berlaku 10 menit) dan tautan atur ulang kata sandi.</p>

    @if ($terkirim)
        <div class="mb-5 p-3.5 rounded-[10px] bg-emerald-50 border border-emerald-200 text-xs sm:text-sm text-emerald-800 space-y-1">
            <p class="font-semibold">Kode OTP &amp; tautan telah dikirim!</p>
            <p>Periksa kotak masuk email Anda. Anda dapat memasukkan <strong>kode OTP 6 digit</strong> di bawah ini (berlaku 10 menit) atau langsung klik tautan di dalam email.</p>
        </div>

        <form wire:submit="resetDenganOtp" class="space-y-4">
            <x-form.input
                label="Email"
                name="email"
                type="email"
                wire:model="email"
                required
            />

            <x-form.input
                label="Kode OTP (6 Digit)"
                name="otp"
                wire:model="otp"
                placeholder="Contoh: 482910"
                maxlength="6"
                class="tabular-nums tracking-widest font-semibold"
                required
            />

            <x-form.input
                label="Kata Sandi Baru"
                name="password"
                type="password"
                wire:model="password"
                placeholder="Minimal 8 karakter"
                required
            />

            <x-form.input
                label="Ulangi Kata Sandi Baru"
                name="password_confirmation"
                type="password"
                wire:model="password_confirmation"
                required
            />

            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="resetDenganOtp">Atur Ulang Kata Sandi</span>
                <span wire:loading wire:target="resetDenganOtp">Memproses...</span>
            </x-ui.button>

            <div class="text-center pt-1">
                <button type="button" wire:click="kirimTautan" class="text-xs font-semibold text-[#1D4ED8] hover:underline cursor-pointer">
                    Kirim Ulang Kode OTP
                </button>
            </div>
        </form>
    @else
        <form wire:submit="kirimTautan" class="space-y-4">
            <x-form.input
                label="Email"
                name="email"
                type="email"
                wire:model="email"
                placeholder="nama@gmail.com"
                required
            />

            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="kirimTautan">Kirim Kode OTP &amp; Tautan</span>
                <span wire:loading wire:target="kirimTautan">Mengirim...</span>
            </x-ui.button>
        </form>
    @endif

    <p class="text-center text-sm text-slate-600 mt-5">
        <a href="{{ route('login') }}" class="font-semibold text-[#0F172A] hover:underline">Kembali ke halaman masuk</a>
    </p>
</div>
