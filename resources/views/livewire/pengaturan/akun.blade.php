<div>
    <x-layout.content-header
        title="Profil Akun"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Profil Akun'],
        ]"
    />

    <div class="max-w-2xl">
        <x-ui.card :padding="false">
            <!-- Navigasi 2 Tab -->
            <div class="border-b border-slate-200/80 px-5 pt-3 flex gap-6" role="tablist">
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $tab === 'profil' ? 'true' : 'false' }}"
                    wire:click="$set('tab', 'profil')"
                    class="pb-3 text-sm font-semibold border-b-2 transition-colors cursor-pointer {{ $tab === 'profil' ? 'border-[#1D4ED8] text-[#1D4ED8]' : 'border-transparent text-slate-500 hover:text-[#0F172A]' }}"
                >
                    Informasi Akun
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $tab === 'sandi' ? 'true' : 'false' }}"
                    wire:click="$set('tab', 'sandi')"
                    class="pb-3 text-sm font-semibold border-b-2 transition-colors cursor-pointer {{ $tab === 'sandi' ? 'border-[#1D4ED8] text-[#1D4ED8]' : 'border-transparent text-slate-500 hover:text-[#0F172A]' }}"
                >
                    Ubah Kata Sandi
                </button>
            </div>

            <div class="p-5 sm:p-6">
                @if ($tab === 'profil')
                    <form wire:submit="simpanProfil" class="space-y-4">
                        <x-form.input
                            label="Nama Lengkap"
                            name="name"
                            wire:model="name"
                            required
                        />

                        <x-form.input
                            label="Email"
                            name="email"
                            type="email"
                            wire:model="email"
                            required
                        />

                        <div class="pt-1">
                            <x-ui.button type="submit" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="simpanProfil">Simpan Profil</span>
                                <span wire:loading wire:target="simpanProfil">Menyimpan...</span>
                            </x-ui.button>
                        </div>
                    </form>
                @else
                    <form wire:submit="ubahKataSandi" class="space-y-4">
                        <x-form.input
                            label="Kata Sandi Saat Ini"
                            name="current_password"
                            type="password"
                            wire:model="current_password"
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

                        <div class="pt-1">
                            <x-ui.button type="submit" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="ubahKataSandi">Perbarui Kata Sandi</span>
                                <span wire:loading wire:target="ubahKataSandi">Memperbarui...</span>
                            </x-ui.button>
                        </div>
                    </form>
                @endif
            </div>
        </x-ui.card>
    </div>
</div>
