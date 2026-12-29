<div>
    <h2 class="text-lg font-bold text-[#0F172A] mb-1">Atur Ulang Kata Sandi</h2>
    <p class="text-sm text-slate-600 mb-6">Buat kata sandi baru untuk akun Anda.</p>

    <form wire:submit="resetKataSandi" class="space-y-4">
        <x-form.input
            label="Email"
            name="email"
            type="email"
            wire:model="email"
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
            <span wire:loading.remove wire:target="resetKataSandi">Simpan Kata Sandi Baru</span>
            <span wire:loading wire:target="resetKataSandi">Menyimpan...</span>
        </x-ui.button>
    </form>
</div>
