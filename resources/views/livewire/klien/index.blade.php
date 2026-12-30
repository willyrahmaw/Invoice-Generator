@php
    use Illuminate\Support\Str;
@endphp

<div>
    <x-layout.content-header
        title="Daftar Klien"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Klien'],
        ]"
    />

    <!-- Ringkasan Klien & Tagihan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5 mb-6">
        <x-ui.info-box
            label="Total Klien"
            :value="number_format($ringkasanKlien['total_klien'], 0, ',', '.') . ' Klien'"
            sublabel="Kontak usaha tersimpan"
            tone="navy"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Total Lunas"
            :value="Str::rupiah($ringkasanKlien['lunas_nominal'])"
            :sublabel="$ringkasanKlien['lunas_jumlah'] . ' invoice lunas'"
            tone="emerald"
            :href="route('invoice.daftar', ['status' => 'lunas'])"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Belum Dibayar"
            :value="Str::rupiah($ringkasanKlien['belum_nominal'])"
            :sublabel="$ringkasanKlien['belum_jumlah'] . ' invoice berjalan'"
            tone="amber"
            :href="route('invoice.daftar', ['status' => 'belum_dibayar'])"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Terlambat"
            :value="Str::rupiah($ringkasanKlien['terlambat_nominal'])"
            :sublabel="$ringkasanKlien['terlambat_jumlah'] . ' invoice jatuh tempo'"
            tone="rose"
            :href="route('invoice.daftar', ['status' => 'terlambat'])"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>
    </div>

    <x-ui.card
        title="Data Klien"
        subtitle="Kelola profil klien dan pantau ringkasan tagihannya"
        :padding="false"
    >
        <x-slot:actions>
            <x-ui.button type="button" size="sm" wire:click="bukaModalTambah">
                + Tambah Klien
            </x-ui.button>
        </x-slot:actions>

        <div class="p-4 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-slate-50/40 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="relative w-full sm:max-w-md">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="cari"
                    placeholder="Cari nama klien, perusahaan, email, atau telepon..."
                    class="w-full rounded-[10px] border border-slate-300 bg-white pl-10 pr-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8] transition-colors"
                >
            </div>
            <p class="text-xs text-slate-500 tabular-nums shrink-0">
                Menampilkan <strong class="text-[#0F172A]">{{ $kliens->count() }}</strong> dari <strong class="text-[#0F172A]">{{ $kliens->total() }}</strong> klien
            </p>
        </div>

        <div wire:loading.flex wire:target="cari" class="p-5">
            <x-ui.skeleton :lines="4" class="w-full" />
        </div>

        <div wire:loading.remove wire:target="cari">
            @if ($kliens->isEmpty())
                <x-ui.empty-state
                    title="Belum ada klien"
                    description="Tambahkan data klien agar lebih cepat saat membuat invoice."
                >
                    <x-slot:action>
                        <x-ui.button type="button" size="sm" wire:click="bukaModalTambah">
                            Tambah Klien Pertama
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Klien</th>
                        <th class="px-5 py-3.5">Perusahaan / Instansi</th>
                        <th class="px-5 py-3.5">Kontak</th>
                        <th class="px-5 py-3.5 text-center">Invoice</th>
                        <th class="px-5 py-3.5 text-right">Ringkasan Tagihan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($kliens as $klien)
                        <tr wire:key="klien-row-{{ $klien->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($klien->logo_path)
                                        <img src="{{ asset('storage/' . $klien->logo_path) }}" alt="Logo {{ $klien->nama }}" class="w-9 h-9 rounded-[8px] object-contain border border-slate-200 bg-white p-0.5 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-[8px] bg-blue-50 text-[#1D4ED8] border border-blue-100 text-xs font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($klien->nama, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('klien.detail', $klien) }}" class="font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline truncate block">{{ $klien->nama }}</a>
                                        @if ($klien->alamat)
                                            <p class="text-xs text-slate-500 truncate max-w-[220px]">{{ $klien->alamat }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 text-sm">
                                {{ $klien->perusahaan ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 text-xs space-y-0.5">
                                <div>{{ $klien->email ?? '-' }}</div>
                                @if ($klien->telepon)
                                    <div class="text-slate-500 tabular-nums">{{ $klien->telepon }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center tabular-nums">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $klien->invoices_count > 0 ? 'bg-blue-50 text-[#1D4ED8] border border-blue-200/70' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $klien->invoices_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs tabular-nums whitespace-nowrap space-y-0.5">
                                @if (($klien->total_lunas_sum ?? 0) > 0 || ($klien->total_belum_sum ?? 0) > 0)
                                    <div class="text-emerald-700 font-semibold">Lunas: {{ Str::rupiah((int) ($klien->total_lunas_sum ?? 0)) }}</div>
                                    @if (($klien->total_belum_sum ?? 0) > 0)
                                        <div class="text-amber-700 font-medium">Belum bayar: {{ Str::rupiah((int) $klien->total_belum_sum) }}</div>
                                    @endif
                                @else
                                    <span class="text-slate-400">Belum ada tagihan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 text-xs font-medium">
                                    <button
                                        type="button"
                                        wire:click="bukaModalEdit({{ $klien->id }})"
                                        class="px-2.5 py-1.5 rounded-[8px] border border-slate-200 bg-white text-[#0F172A] hover:bg-slate-100 transition-colors cursor-pointer"
                                    >
                                        Edit
                                    </button>
                                    @if ($klien->invoices_count === 0)
                                        <button
                                            type="button"
                                            wire:click="bukaModalHapus({{ $klien->id }})"
                                            class="px-2.5 py-1.5 rounded-[8px] border border-rose-200 bg-rose-50/70 text-rose-700 hover:bg-rose-100 transition-colors cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    @else
                                        <span
                                            class="px-2.5 py-1.5 rounded-[8px] border border-slate-200/70 bg-slate-50 text-slate-400 cursor-not-allowed"
                                            title="Klien yang memiliki invoice tidak dapat dihapus"
                                        >
                                            Hapus
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($kliens as $klien)
                            <div wire:key="klien-mob-{{ $klien->id }}" class="p-4 space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if ($klien->logo_path)
                                            <img src="{{ asset('storage/' . $klien->logo_path) }}" alt="Logo {{ $klien->nama }}" class="w-9 h-9 rounded-[8px] object-contain border border-slate-200 bg-white p-0.5 shrink-0">
                                        @else
                                            <div class="w-9 h-9 rounded-[8px] bg-blue-50 text-[#1D4ED8] border border-blue-100 text-xs font-bold flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($klien->nama, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('klien.detail', $klien) }}" class="font-semibold text-sm text-[#0F172A] hover:text-[#1D4ED8] hover:underline truncate block">{{ $klien->nama }}</a>
                                            @if ($klien->perusahaan)
                                                <p class="text-xs text-slate-600 truncate">{{ $klien->perusahaan }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-[#1D4ED8] border border-blue-200/70 tabular-nums shrink-0">
                                        {{ $klien->invoices_count }} invoice
                                    </span>
                                </div>

                                <p class="text-xs text-slate-500">
                                    {{ collect([$klien->email, $klien->telepon])->filter()->implode(' • ') ?: '-' }}
                                </p>

                                @if (($klien->total_lunas_sum ?? 0) > 0 || ($klien->total_belum_sum ?? 0) > 0)
                                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs tabular-nums bg-slate-50 rounded-[8px] px-3 py-2 border border-slate-200/70">
                                        <span class="text-emerald-700 font-semibold">Lunas: {{ Str::rupiah((int) ($klien->total_lunas_sum ?? 0)) }}</span>
                                        @if (($klien->total_belum_sum ?? 0) > 0)
                                            <span class="text-amber-700 font-medium">Belum bayar: {{ Str::rupiah((int) $klien->total_belum_sum) }}</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="flex gap-2 pt-1 text-xs font-medium border-t border-slate-100">
                                    <button type="button" wire:click="bukaModalEdit({{ $klien->id }})" class="px-3 py-1.5 rounded-[8px] border border-slate-200 bg-white text-[#0F172A]">Edit</button>
                                    @if ($klien->invoices_count === 0)
                                        <button type="button" wire:click="bukaModalHapus({{ $klien->id }})" class="px-3 py-1.5 rounded-[8px] border border-rose-200 bg-rose-50/70 text-rose-700">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>

                @if ($kliens->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200/80">
                        {{ $kliens->links() }}
                    </div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <!-- Modal Tambah/Edit Klien -->
    <x-ui.modal name="modal-form-klien" :title="$editingId ? 'Edit Klien' : 'Tambah Klien'">
        <form wire:submit="simpan" class="space-y-4">
            <x-form.input
                label="Nama Klien"
                name="nama"
                wire:model="nama"
                placeholder="Contoh: Siti Aminah"
                required
            />
            <x-form.select label="Jenis Kelamin (Opsional)" name="jenis_kelamin" wire:model="jenis_kelamin">
                <option value="">Tidak ditentukan (Bapak/Ibu)</option>
                <option value="L">Laki-laki (Bapak)</option>
                <option value="P">Perempuan (Ibu)</option>
            </x-form.select>
            <x-form.input
                label="Perusahaan / Instansi (Opsional)"
                name="perusahaan"
                wire:model="perusahaan"
                placeholder="Contoh: Kopi Senja Indonesia"
            />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form.input
                    label="Email"
                    name="email"
                    type="email"
                    wire:model="email"
                    placeholder="klien@email.com"
                />
                <x-form.input
                    label="Telepon"
                    name="telepon"
                    wire:model="telepon"
                    placeholder="0812-xxxx-xxxx"
                />
            </div>
            <x-form.textarea
                label="Alamat"
                name="alamat"
                wire:model="alamat"
                placeholder="Alamat lengkap klien"
            />
            <div class="space-y-1.5">
                <label class="block text-sm font-medium text-[#0F172A]">Logo Klien (Opsional)</label>
                @if ($logoExisting)
                    <div class="flex items-center gap-3 mb-2">
                        <img src="{{ asset('storage/' . $logoExisting) }}" alt="Logo Klien" class="h-10 rounded-[8px] border border-slate-200 p-1 bg-white object-contain">
                        <button type="button" wire:click="hapusLogoKlien" class="text-xs font-medium text-rose-700 hover:underline cursor-pointer">
                            Hapus Logo
                        </button>
                    </div>
                @endif
                <input
                    type="file"
                    wire:model="logoUpload"
                    accept="image/png,image/jpeg"
                    class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A] hover:file:bg-slate-200"
                >
                <p class="text-xs text-slate-500">Format PNG atau JPG, maksimal 2 MB.</p>
                @error('logoUpload')
                    <p class="text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-form-klien')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    Simpan
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <!-- Modal Hapus Klien -->
    <x-ui.modal name="modal-hapus-klien" title="Hapus Klien">
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Yakin ingin menghapus data klien ini?</p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-hapus-klien')">
                    Batal
                </x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="konfirmasiHapus">
                    Hapus
                </x-ui.button>
            </div>
        </div>
    </x-ui.modal>
</div>
