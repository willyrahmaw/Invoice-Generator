<div>
    <h2 class="text-lg font-bold text-[#0F172A] mb-1">Masuk ke Akun Anda</h2>
    <p class="text-sm text-slate-600 mb-6">Masukkan email dan kata sandi untuk melanjutkan.</p>

    <form wire:submit="masuk" class="space-y-4">
        <div class="hidden" aria-hidden="true">
            <label for="login_website_url">Website</label>
            <input id="login_website_url" type="text" wire:model="website_url" tabindex="-1" autocomplete="off">
        </div>
        <x-form.input
            label="Email"
            name="email"
            type="email"
            wire:model="email"
            placeholder="nama@usaha.com"
            autocomplete="email"
            required
        />

        <x-form.input
            label="Kata Sandi"
            name="password"
            type="password"
            wire:model="password"
            placeholder="••••••••"
            autocomplete="current-password"
            required
        />

        <div class="flex items-center justify-between pt-1">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input
                    type="checkbox"
                    wire:model="remember"
                    class="rounded border-slate-300 text-[#0F172A] focus:ring-[#0F172A]"
                >
                <span>Ingat saya</span>
            </label>

            <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#0F172A] hover:underline">
                Lupa kata sandi?
            </a>
        </div>

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="masuk">Masuk</span>
            <span wire:loading wire:target="masuk">Memproses...</span>
        </x-ui.button>
    </form>

    <p class="text-center text-sm text-slate-600 mt-5">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-[#0F172A] hover:underline">Daftar gratis</a>
    </p>
</div>
