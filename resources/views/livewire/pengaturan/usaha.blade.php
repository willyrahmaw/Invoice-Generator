<div x-data="{ tab: @entangle('tab') }">
    <x-layout.content-header
        title="Pengaturan Usaha"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Pengaturan Usaha'],
        ]"
    />

    <!-- Info Usaha Aktif & Tab Navigasi -->
    <div class="mb-6 bg-white rounded-[12px] border border-slate-200/90 shadow-[0_1px_3px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-3">
                @if ($logoExisting)
                    <img src="{{ asset('storage/' . $logoExisting) }}" alt="Logo" class="w-10 h-10 rounded-[8px] object-contain border border-slate-200 bg-white p-0.5 shrink-0">
                @else
                    <div class="w-10 h-10 rounded-[8px] bg-[#1D4ED8] text-white text-sm font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($nama_usaha ?: 'U', 0, 1)) }}
                    </div>
                @endif
                <div>
                    <p class="text-xs font-medium text-slate-500">Sedang Mengelola Usaha</p>
                    <p class="text-base font-bold text-[#0F172A]">{{ $nama_usaha }}</p>
                </div>
            </div>

            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#1D4ED8] border border-blue-200/80 self-start sm:self-center">
                Total Usaha: {{ $daftarUsaha->count() }}
            </span>
        </div>

        <div class="px-3 sm:px-5 flex items-center gap-1 overflow-x-auto border-b border-slate-200/80 bg-white" role="tablist">
            @php
                $tabs = [
                    'profil' => 'Profil & Logo',
                    'rekening' => 'Rekening & QRIS',
                    'dokumen' => 'Template, TTD & Stempel',
                    'usaha' => 'Daftar Usaha',
                    'staf' => 'Staf & Tim',
                    'backup' => 'Backup Data',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    role="tab"
                    @click="tab = '{{ $key }}'"
                    :aria-selected="(tab === '{{ $key }}').toString()"
                    :class="tab === '{{ $key }}'
                        ? 'border-[#1D4ED8] text-[#1D4ED8] font-semibold'
                        : 'border-transparent text-slate-600 hover:text-[#0F172A] hover:border-slate-300'"
                    class="px-3.5 py-3 text-xs sm:text-sm border-b-2 whitespace-nowrap transition-colors cursor-pointer"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <form wire:submit="simpan" class="space-y-6">
        <!-- TAB 1: PROFIL & LOGO -->
        <div x-show="tab === 'profil'" class="space-y-6">
            <x-ui.card title="Profil Usaha" subtitle="Informasi ini tampil di header invoice, penawaran, dan surat jalan">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-8 space-y-4">
                        <x-form.input
                            label="Nama Usaha"
                            name="nama_usaha"
                            wire:model="nama_usaha"
                            required
                        />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-form.input
                                label="Email Usaha"
                                name="email"
                                type="email"
                                wire:model="email"
                            />
                            <x-form.input
                                label="Nomor Telepon"
                                name="telepon"
                                wire:model="telepon"
                            />
                        </div>

                        <x-form.textarea
                            label="Alamat Usaha"
                            name="alamat"
                            wire:model="alamat"
                        />
                    </div>

                    <div class="lg:col-span-4 space-y-3 lg:border-l lg:border-slate-200/80 lg:pl-6">
                        <label class="block text-sm font-medium text-[#0F172A]">Logo Usaha</label>
                        @if ($logoExisting)
                            <div class="p-3 rounded-[10px] border border-slate-200 bg-slate-50 flex flex-col items-start gap-2">
                                <img src="{{ asset('storage/' . $logoExisting) }}" alt="Logo Usaha" class="h-16 object-contain bg-white rounded p-1 border border-slate-200">
                                <button type="button" wire:click="hapusLogo" class="text-xs font-medium text-rose-700 hover:underline cursor-pointer">
                                    Hapus Logo
                                </button>
                            </div>
                        @endif
                        <input
                            type="file"
                            wire:model="logoUpload"
                            accept="image/png,image/jpeg"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A] hover:file:bg-slate-200"
                        >
                        <p class="text-xs text-slate-500">Format PNG atau JPG, maksimal 2 MB.</p>
                        @error('logoUpload')
                            <p class="text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-ui.card>
        </div>

        <!-- TAB 2: REKENING & QRIS -->
        <div x-show="tab === 'rekening'" x-cloak class="space-y-6">
            <x-ui.card title="Rekening Pembayaran & QRIS" subtitle="Simpan lebih dari satu rekening bank untuk dipilih saat membuat invoice">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-8 space-y-5">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Rekening Utama</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <x-form.input
                                    label="Nama Bank"
                                    name="nama_bank"
                                    wire:model="nama_bank"
                                    placeholder="Contoh: BCA"
                                />
                                <x-form.input
                                    label="Nomor Rekening"
                                    name="no_rekening"
                                    wire:model="no_rekening"
                                    class="tabular-nums"
                                />
                                <x-form.input
                                    label="Atas Nama"
                                    name="atas_nama_rekening"
                                    wire:model="atas_nama_rekening"
                                />
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-200/80 space-y-3">
                            <p class="text-sm font-medium text-[#0F172A]">Daftar Rekening Bank Tersimpan ({{ $daftarRekening->count() }})</p>

                            @if ($daftarRekening->isNotEmpty())
                                <div class="space-y-2">
                                    @foreach ($daftarRekening as $rek)
                                        <div wire:key="rek-{{ $rek->id }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-[10px] border border-slate-200 bg-slate-50/60">
                                            <div class="text-sm">
                                                <span class="font-semibold text-[#0F172A]">{{ $rek->nama_bank }}</span>
                                                <span class="mx-1 text-slate-400">•</span>
                                                <span class="tabular-nums font-medium text-slate-700">{{ $rek->no_rekening }}</span>
                                                @if ($rek->atas_nama_rekening)
                                                    <span class="text-xs text-slate-500 ml-1">(a.n. {{ $rek->atas_nama_rekening }})</span>
                                                @endif
                                                @if ($rek->is_utama)
                                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-[#1D4ED8] border border-blue-200">Utama</span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-2 text-xs">
                                                @if (! $rek->is_utama)
                                                    <button type="button" wire:click="jadikanRekeningUtama({{ $rek->id }})" class="px-2.5 py-1 rounded-[8px] border border-slate-200 bg-white text-[#0F172A] hover:bg-slate-100 cursor-pointer">
                                                        Jadikan Utama
                                                    </button>
                                                @endif
                                                <button type="button" wire:click="hapusRekening({{ $rek->id }})" class="px-2.5 py-1 rounded-[8px] border border-rose-200 bg-rose-50/70 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="p-3.5 rounded-[10px] border border-dashed border-slate-300 bg-white space-y-3">
                                <p class="text-xs font-semibold text-slate-600">+ Tambah Rekening Bank Lainnya</p>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <x-form.input
                                        label="Bank"
                                        name="rekeningBaruBank"
                                        wire:model="rekeningBaruBank"
                                        placeholder="Contoh: Mandiri"
                                    />
                                    <x-form.input
                                        label="No. Rekening"
                                        name="rekeningBaruNomor"
                                        wire:model="rekeningBaruNomor"
                                        placeholder="137000xxxx"
                                        class="tabular-nums"
                                    />
                                    <x-form.input
                                        label="Atas Nama (Opsional)"
                                        name="rekeningBaruAtasNama"
                                        wire:model="rekeningBaruAtasNama"
                                        placeholder="Nama pemilik rekening"
                                    />
                                </div>
                                <div class="flex justify-end">
                                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="tambahRekening">
                                        Tambah Rekening
                                    </x-ui.button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-4 space-y-3 lg:border-l lg:border-slate-200/80 lg:pl-6">
                        <label class="block text-sm font-medium text-[#0F172A]">Gambar QRIS Statis Usaha</label>
                        @if ($qrisExisting)
                            <div class="p-3 rounded-[10px] border border-slate-200 bg-slate-50 flex flex-col items-start gap-2">
                                <img src="{{ asset('storage/' . $qrisExisting) }}" alt="QRIS Usaha" class="h-28 rounded-[8px] border border-slate-200 p-1 bg-white object-contain">
                                <button type="button" wire:click="hapusQris" class="text-xs font-medium text-rose-700 hover:underline cursor-pointer">
                                    Hapus QRIS
                                </button>
                            </div>
                        @endif
                        <input
                            type="file"
                            wire:model="qrisUpload"
                            accept="image/png,image/jpeg"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A] hover:file:bg-slate-200"
                        >
                        <p class="text-xs text-slate-500">Format PNG atau JPG, maksimal 2 MB. Ditampilkan di halaman publik &amp; PDF invoice.</p>
                        @error('qrisUpload')
                            <p class="text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-ui.card>
        </div>

        <!-- TAB 3: TEMPLATE, TTD & STEMPEL -->
        <div x-show="tab === 'dokumen'" x-cloak class="space-y-6">
            <x-ui.card title="Pengaturan Default Invoice, Tanda Tangan & Stempel">
                <div class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <div class="sm:col-span-3">
                            <x-form.input
                                label="Tarif Pajak Default (%)"
                                name="tarif_pajak_default"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                wire:model="tarif_pajak_default"
                                class="tabular-nums"
                            />
                        </div>
                        <div class="sm:col-span-9">
                            <x-form.textarea
                                label="Catatan Default Invoice"
                                name="catatan_default"
                                wire:model="catatan_default"
                            />
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200/80 space-y-2">
                        <label class="block text-sm font-medium text-[#0F172A]">Template Gaya Invoice Default (30 Pilihan)</label>
                        <x-form.template-picker wire-model="template_invoice" :selected="$template_invoice" />
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-3 border-t border-slate-200/80">
                        <!-- TTD Default -->
                        <div class="space-y-3">
                            <label class="block text-sm font-medium text-[#0F172A]">Tanda Tangan Default</label>
                            <div class="flex flex-wrap gap-2">
                                @if ($ttdExisting)
                                    <button type="button" wire:click="$set('modeTtd', 'simpan_lama')" class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'simpan_lama' ? 'bg-[#1D4ED8] text-white border-[#1D4ED8]' : 'bg-white text-slate-700 border-slate-300' }}">
                                        Gunakan TTD Saat Ini
                                    </button>
                                @endif
                                <button type="button" wire:click="$set('modeTtd', 'gambar')" class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'gambar' ? 'bg-[#1D4ED8] text-white border-[#1D4ED8]' : 'bg-white text-slate-700 border-slate-300' }}">
                                    Gambar di Canvas
                                </button>
                                <button type="button" wire:click="$set('modeTtd', 'upload')" class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'upload' ? 'bg-[#1D4ED8] text-white border-[#1D4ED8]' : 'bg-white text-slate-700 border-slate-300' }}">
                                    Upload Gambar
                                </button>
                                <button type="button" wire:click="$set('modeTtd', 'tanpa')" class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'tanpa' ? 'bg-[#1D4ED8] text-white border-[#1D4ED8]' : 'bg-white text-slate-700 border-slate-300' }}">
                                    Tanpa TTD
                                </button>
                            </div>

                            @if ($modeTtd === 'simpan_lama' && $ttdExisting)
                                <div class="p-3 bg-slate-50 border border-slate-200 rounded-[10px] inline-block">
                                    <img src="{{ asset('storage/' . $ttdExisting) }}" alt="TTD Default" class="h-16 object-contain">
                                </div>
                            @elseif ($modeTtd === 'gambar')
                                <div x-data="canvasTtd('ttdDataUrl')" wire:ignore class="space-y-2">
                                    <canvas
                                        x-ref="canvas"
                                        width="420"
                                        height="140"
                                        @mousedown="mulai($event)"
                                        @mousemove="gerak($event)"
                                        @mouseup="selesai()"
                                        @mouseleave="selesai()"
                                        @touchstart.prevent="mulai($event)"
                                        @touchmove.prevent="gerak($event)"
                                        @touchend.prevent="selesai()"
                                        class="w-full max-w-md h-36 bg-white border border-slate-300 rounded-[10px] cursor-crosshair touch-none"
                                    ></canvas>
                                    <button type="button" @click="hapus()" class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                                        Bersihkan
                                    </button>
                                </div>
                            @elseif ($modeTtd === 'upload')
                                <input
                                    type="file"
                                    wire:model="ttdUpload"
                                    accept="image/png,image/jpeg"
                                    class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A]"
                                >
                                <p class="text-xs text-slate-500">Format PNG atau JPG, maksimal 2 MB.</p>
                                @error('ttdUpload')
                                    <p class="text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <!-- Stempel / Cap Usaha -->
                        <div class="space-y-3">
                            <label class="block text-sm font-medium text-[#0F172A]">Stempel / Cap Usaha (Opsional)</label>
                            @if ($stempelExisting)
                                <div class="flex items-center gap-4">
                                    <img src="{{ asset('storage/' . $stempelExisting) }}" alt="Stempel Usaha" class="h-16 rounded-[8px] border border-slate-200 p-1 bg-white object-contain">
                                    <button type="button" wire:click="hapusStempel" class="text-xs font-medium text-rose-700 hover:underline cursor-pointer">
                                        Hapus Stempel
                                    </button>
                                </div>
                            @endif
                            <input
                                type="file"
                                wire:model="stempelUpload"
                                accept="image/png,image/jpeg"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A] hover:file:bg-slate-200"
                            >
                            <p class="text-xs text-slate-500">Disarankan PNG latar transparan, maksimal 2 MB. Tampil di area tanda tangan invoice, kuitansi, &amp; surat jalan.</p>
                            @error('stempelUpload')
                                <p class="text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div x-show="!['usaha', 'staf', 'backup'].includes(tab)" class="flex justify-end">
            <x-ui.button type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="simpan">Simpan Pengaturan</span>
                <span wire:loading wire:target="simpan">Menyimpan...</span>
            </x-ui.button>
        </div>
    </form>

    <!-- TAB 4: DAFTAR USAHA -->
    <div x-show="tab === 'usaha'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7">
                <x-ui.card title="Daftar Usaha Anda ({{ $daftarUsaha->count() }})" subtitle="Kelola beberapa usaha dalam 1 akun dan beralih usaha aktif kapan saja">
                    <div class="space-y-2.5">
                        @foreach ($daftarUsaha as $u)
                            <div wire:key="usaha-item-{{ $u->id }}" class="p-3.5 rounded-[10px] border flex items-center justify-between gap-3 {{ $usahaAktif && $u->id === $usahaAktif->id ? 'border-[#1D4ED8] bg-[#EFF6FF]/60' : 'border-slate-200 bg-white' }}">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($u->logo_path)
                                        <img src="{{ asset('storage/' . $u->logo_path) }}" alt="Logo" class="w-10 h-10 rounded-[8px] object-contain border border-slate-200 bg-white p-0.5 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-[8px] bg-slate-100 text-[#0F172A] text-xs font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($u->nama_usaha, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-[#0F172A] truncate">{{ $u->nama_usaha }}</p>
                                        <p class="text-xs text-slate-500 truncate">{{ $u->alamat ?: ($u->telepon ?: 'Belum ada alamat') }}</p>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    @if ($usahaAktif && $u->id === $usahaAktif->id)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#1D4ED8] text-white">
                                            Aktif
                                        </span>
                                    @else
                                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="aktifkanUsaha({{ $u->id }})">
                                            Aktifkan
                                        </x-ui.button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>

            <div class="lg:col-span-5">
                <x-ui.card title="+ Tambah Usaha Baru" subtitle="Buat profil usaha terpisah untuk brand atau cabang lain">
                    <div class="space-y-3">
                        <x-form.input
                            label="Nama Usaha Baru"
                            name="usahaBaruNama"
                            wire:model="usahaBaruNama"
                            placeholder="Contoh: Kopi Senja Cabang Bandung"
                        />
                        <x-form.input
                            label="Telepon (Opsional)"
                            name="usahaBaruTelepon"
                            wire:model="usahaBaruTelepon"
                            placeholder="0812-xxxx-xxxx"
                        />
                        <x-form.textarea
                            label="Alamat (Opsional)"
                            name="usahaBaruAlamat"
                            wire:model="usahaBaruAlamat"
                            placeholder="Alamat lengkap usaha baru"
                        />
                        <div class="flex justify-end pt-1">
                            <x-ui.button type="button" wire:click="buatUsahaBaru" wire:loading.attr="disabled">
                                Buat &amp; Aktifkan Usaha
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>

    <!-- TAB 5: STAF & TIM -->
    <div x-show="tab === 'staf'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7">
                <x-ui.card title="Tim & Staf Usaha ({{ $daftarStaf->count() }})" subtitle="Staf dapat membuat invoice, penawaran, surat jalan, dan mencatat pengeluaran tanpa mengubah pengaturan usaha">
                    @if ($daftarStaf->isEmpty())
                        <x-ui.empty-state
                            title="Belum ada staf"
                            description="Tambahkan akun staf di sebelah kanan agar kasir atau admin dapat membantu operasional tanpa akses ke pengaturan sensitif."
                        />
                    @else
                        <div class="space-y-3">
                            @foreach ($daftarStaf as $staf)
                                <div wire:key="staf-item-{{ $staf->id }}" class="p-4 rounded-[10px] border border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-full bg-blue-50 text-[#1D4ED8] border border-blue-200/80 text-xs font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($staf->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="font-semibold text-sm text-[#0F172A] truncate">{{ $staf->name }}</p>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-[#1D4ED8] border border-blue-200">
                                                    {{ $staf->pivot->jabatan ?? 'Staf Kasir' }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-500 truncate">{{ $staf->email }}</p>
                                        </div>
                                    </div>
                                    <button type="button" wire:click="hapusStaf({{ $staf->id }})" class="px-3 py-1.5 rounded-[8px] border border-rose-200 bg-rose-50/70 text-xs font-medium text-rose-700 hover:bg-rose-100 cursor-pointer shrink-0 self-start sm:self-center">
                                        Cabut Akses
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            </div>

            <div class="lg:col-span-5">
                <x-ui.card title="+ Undang / Tambah Staf" subtitle="Buat akun login staf khusus untuk {{ $nama_usaha }}">
                    <div class="space-y-4">
                        <x-form.input
                            label="Nama Staf"
                            name="stafNama"
                            wire:model="stafNama"
                            placeholder="Contoh: Rina Kasir"
                        />
                        <x-form.input
                            label="Email Login Staf"
                            name="stafEmail"
                            type="email"
                            wire:model="stafEmail"
                            placeholder="staf@usaha.com"
                        />
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-form.input
                                label="Kata Sandi Awal"
                                name="stafPassword"
                                type="password"
                                wire:model="stafPassword"
                                placeholder="Min. 8 karakter"
                            />
                            <x-form.input
                                label="Jabatan"
                                name="stafJabatan"
                                wire:model="stafJabatan"
                                placeholder="Staf Kasir"
                            />
                        </div>
                        <div class="p-3 rounded-[8px] bg-slate-50 border border-slate-200/80 text-xs text-slate-600">
                            <strong>Hak Akses Staf:</strong> Dapat membuat/mengedit invoice, penawaran, surat jalan, klien, dan pengeluaran; tidak dapat mengubah pengaturan usaha/rekening atau menghapus data.
                        </div>
                        <div class="flex justify-end pt-1">
                            <x-ui.button type="button" wire:click="tambahStaf" wire:loading.attr="disabled">
                                Tambah Staf
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>

    <!-- TAB 6: BACKUP DATA -->
    <div x-show="tab === 'backup'" x-cloak class="space-y-6">
        <x-ui.card title="Backup Data & Arsip Lengkap (.ZIP)" subtitle="Unduh seluruh file dan laporan Excel/CSV untuk usaha aktif ({{ $nama_usaha }})">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                <div class="p-4 rounded-[10px] border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-[8px] bg-blue-50 text-[#1D4ED8] border border-blue-200 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                            </svg>
                        </span>
                        <h3 class="text-sm font-bold text-[#0F172A]">Folder <code class="text-[#1D4ED8]">files/</code></h3>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Berisi seluruh aset dan lampiran usaha: logo usaha, gambar QRIS statis, tanda tangan default, stempel usaha, logo klien, serta bukti transfer pembayaran klien.
                    </p>
                </div>

                <div class="p-4 rounded-[10px] border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-[8px] bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </span>
                        <h3 class="text-sm font-bold text-[#0F172A]">Folder <code class="text-emerald-700">laporan/</code> (8 File Excel/CSV)</h3>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Berisi Rekap Invoice, Detail Item Invoice, Riwayat Pembayaran, Penawaran Harga, Surat Jalan, Daftar Klien, Katalog Produk, dan Catatan Pengeluaran.
                    </p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 border-t border-slate-200/80">
                <p class="text-xs text-slate-500">
                    Semua file CSV diformat UTF-8 BOM (pemisah <code class="text-[#0F172A]">;</code>) agar langsung terbuka rapi di Microsoft Excel.
                </p>
                <x-ui.button :href="route('pengaturan.backup.unduh')" class="shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Unduh Backup Lengkap (.ZIP)
                </x-ui.button>
            </div>
        </x-ui.card>
    </div>
</div>
