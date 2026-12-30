<div>
    <x-layout.content-header
        title="Pengaturan Website"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Panel Admin', 'url' => route('admin.panel')],
            ['label' => 'Pengaturan Website'],
        ]"
    />

    <form wire:submit="simpan" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Identitas Website -->
            <div class="lg:col-span-7 space-y-6">
                <x-ui.card title="Identitas & Branding Website" subtitle="Nama aplikasi, tagline, dan logo utama platform">
                    <div class="space-y-4">
                        <x-form.input
                            label="Nama Website / Aplikasi"
                            name="nama_aplikasi"
                            wire:model="nama_aplikasi"
                            placeholder="Contoh: InvoiceUsaha"
                            required
                        />

                        <x-form.input
                            label="Tagline / Slogan"
                            name="tagline"
                            wire:model="tagline"
                            placeholder="Contoh: Pembuatan invoice sederhana untuk usaha kecil Indonesia"
                        />

                        <x-form.input
                            label="Teks Footer (Opsional)"
                            name="footer_teks"
                            wire:model="footer_teks"
                            placeholder="Teks tambahan di footer kanan"
                        />

                        <div class="pt-2 border-t border-slate-200/80 space-y-2">
                            <label class="block text-sm font-medium text-[#0F172A]">Logo Website (Opsional)</label>
                            @if ($logoUpload && method_exists($logoUpload, 'temporaryUrl'))
                                <div class="flex items-center gap-4 mb-2">
                                    <img src="{{ $logoUpload->temporaryUrl() }}" alt="Pratinjau Logo Baru" class="h-12 rounded-[8px] border border-blue-200 p-1 bg-white object-contain">
                                    <span class="text-xs font-medium text-[#1D4ED8]">Pratinjau logo baru (klik Simpan untuk menerapkan)</span>
                                </div>
                            @elseif ($logoExisting)
                                <div class="flex items-center gap-4 mb-2">
                                    <img src="{{ asset('storage/' . $logoExisting) }}" alt="Logo Website" class="h-12 rounded-[8px] border border-slate-200 p-1 bg-white object-contain">
                                    <button type="button" wire:click="hapusLogo" class="text-xs font-medium text-rose-700 hover:underline cursor-pointer">
                                        Hapus Logo
                                    </button>
                                </div>
                            @endif
                            <input
                                type="file"
                                wire:model="logoUpload"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A] hover:file:bg-slate-200"
                            >
                            <p wire:loading wire:target="logoUpload" class="text-xs font-medium text-[#1D4ED8]">Mengunggah logo...</p>
                            <p class="text-xs text-slate-500">Format PNG, JPG, atau WEBP, maksimal 2 MB.</p>
                            @error('logoUpload')
                                <p class="text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </x-ui.card>
            </div>

            <!-- Kontak Admin & Kontrol Akses -->
            <div class="lg:col-span-5 space-y-6">
                <x-ui.card title="Kontak Admin" subtitle="Ditampilkan sebagai kontak bantuan & halaman blokir">
                    <div class="space-y-4">
                        <x-form.input
                            label="Email Admin"
                            name="email_admin"
                            type="email"
                            wire:model="email_admin"
                            placeholder="admin@domainanda.com"
                        />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-form.input
                                label="Telepon Admin"
                                name="telepon_admin"
                                wire:model="telepon_admin"
                                placeholder="021-xxxx-xxxx"
                            />
                            <x-form.input
                                label="WhatsApp Admin"
                                name="whatsapp_admin"
                                wire:model="whatsapp_admin"
                                placeholder="0812-xxxx-xxxx"
                            />
                        </div>

                        <x-form.textarea
                            label="Alamat Kantor (Opsional)"
                            name="alamat_kantor"
                            wire:model="alamat_kantor"
                            placeholder="Alamat pengelola platform"
                        />
                    </div>
                </x-ui.card>

                <x-ui.card title="Kontrol Pendaftaran Publik">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-[#0F172A]">Izinkan Registrasi Baru</p>
                            <p class="text-xs text-slate-500">
                                {{ $registrasi_terbuka ? 'Pengguna baru dapat mendaftar akun secara mandiri.' : 'Pendaftaran publik ditutup sementara oleh admin.' }}
                            </p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            aria-checked="{{ $registrasi_terbuka ? 'true' : 'false' }}"
                            wire:click="$toggle('registrasi_terbuka')"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 {{ $registrasi_terbuka ? 'bg-[#1D4ED8]' : 'bg-slate-300' }}"
                        >
                            <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition duration-200 {{ $registrasi_terbuka ? 'translate-x-5' : 'translate-x-0' }}"></span>
                        </button>
                    </div>
                </x-ui.card>
            </div>
        </div>

        <div class="flex justify-end">
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="simpan,logoUpload">
                <span wire:loading.remove wire:target="simpan,logoUpload">Simpan Pengaturan Website</span>
                <span wire:loading wire:target="logoUpload">Mengunggah logo...</span>
                <span wire:loading wire:target="simpan">Menyimpan...</span>
            </x-ui.button>
        </div>
    </form>
</div>
