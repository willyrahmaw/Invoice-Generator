<div>
    <h2 class="text-lg font-bold text-[#0F172A] mb-1">Buat Akun Baru</h2>
    <p class="text-sm text-slate-600 mb-6">Gratis untuk pemilik usaha kecil di Indonesia.</p>

    <form wire:submit="daftar" class="space-y-4">
        <div class="hidden" aria-hidden="true">
            <label for="daftar_website_url">Website</label>
            <input id="daftar_website_url" type="text" wire:model="website_url" tabindex="-1" autocomplete="off">
        </div>
        <x-form.input
            label="Nama Lengkap"
            name="name"
            wire:model="name"
            placeholder="Contoh: Budi Santoso"
            autocomplete="name"
            required
        />

        <x-form.input
            label="Email"
            name="email"
            type="email"
            wire:model="email"
            placeholder="nama@gmail.com"
            hint="Gunakan email resmi (@gmail.com, @outlook.com, @yahoo.com, @icloud.com)."
            autocomplete="email"
            required
        />

        <x-form.input
            label="Kata Sandi"
            name="password"
            type="password"
            wire:model="password"
            placeholder="Minimal 8 karakter"
            autocomplete="new-password"
            required
        />

        <x-form.input
            label="Ulangi Kata Sandi"
            name="password_confirmation"
            type="password"
            wire:model="password_confirmation"
            placeholder="Ulangi kata sandi"
            autocomplete="new-password"
            required
        />

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="daftar">Daftar Sekarang</span>
            <span wire:loading wire:target="daftar">Mendaftarkan...</span>
        </x-ui.button>
    </form>

    <p class="text-center text-sm text-slate-600 mt-5">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-[#0F172A] hover:underline">Masuk di sini</a>
    </p>
</div>
