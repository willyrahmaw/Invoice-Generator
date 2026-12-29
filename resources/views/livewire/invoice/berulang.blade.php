<div>
    <x-layout.content-header
        title="Invoice Berulang"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Invoice Berulang'],
        ]"
    />

    <x-ui.card :padding="false">
        <x-slot:actions>
            <x-ui.button type="button" size="sm" wire:click="bukaModalTambah">
                + Buat Jadwal Baru
            </x-ui.button>
        </x-slot:actions>

        @if ($jadwals->isEmpty())
            <x-ui.empty-state
                title="Belum ada jadwal invoice berulang"
                description="Jadwalkan pembuatan invoice otomatis tiap minggu atau bulan untuk klien langganan Anda."
            >
                <x-slot:action>
                    <x-ui.button type="button" size="sm" wire:click="bukaModalTambah">
                        Buat Jadwal Pertama
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table>
                <x-slot:head>
                    <th class="px-5 py-3.5">Judul</th>
                    <th class="px-5 py-3.5">Klien</th>
                    <th class="px-5 py-3.5">Frekuensi</th>
                    <th class="px-5 py-3.5">Jadwal Berikutnya</th>
                    <th class="px-5 py-3.5">Mode</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </x-slot:head>

                @foreach ($jadwals as $jadwal)
                    <tr wire:key="berulang-row-{{ $jadwal->id }}" class="hover:bg-slate-50/70">
                        <td class="px-5 py-3.5 font-semibold text-[#0F172A]">{{ $jadwal->judul }}</td>
                        <td class="px-5 py-3.5">{{ $jadwal->klien?->nama ?? '-' }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ $jadwal->frekuensi }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $jadwal->tanggal_berikutnya->translatedFormat('d F Y') }}</td>
                        <td class="px-5 py-3.5 text-xs">{{ $jadwal->otomatis_terbit ? 'Terbit Otomatis' : 'Simpan Draf' }}</td>
                        <td class="px-5 py-3.5">
                            <x-ui.badge-status :tone="$jadwal->is_active ? 'emerald' : 'slate'" :label="$jadwal->is_active ? 'Aktif' : 'Dijeda'" />
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2.5 text-xs font-medium">
                                <button type="button" wire:click="jalankanSekarang({{ $jadwal->id }})" class="text-emerald-700 hover:underline cursor-pointer">
                                    Jalankan
                                </button>
                                <button type="button" wire:click="toggleAktif({{ $jadwal->id }})" class="text-amber-700 hover:underline cursor-pointer">
                                    {{ $jadwal->is_active ? 'Jeda' : 'Aktifkan' }}
                                </button>
                                <button type="button" wire:click="bukaModalEdit({{ $jadwal->id }})" class="text-[#0F172A] hover:underline cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="bukaModalHapus({{ $jadwal->id }})" class="text-rose-700 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($jadwals as $jadwal)
                        <div wire:key="berulang-mob-{{ $jadwal->id }}" class="p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-sm text-[#0F172A]">{{ $jadwal->judul }}</span>
                                <x-ui.badge-status :tone="$jadwal->is_active ? 'emerald' : 'slate'" :label="$jadwal->is_active ? 'Aktif' : 'Dijeda'" />
                            </div>
                            <p class="text-xs text-slate-600">{{ $jadwal->klien?->nama ?? '-' }} • {{ ucfirst($jadwal->frekuensi) }}</p>
                            <p class="text-xs text-slate-500">Berikutnya: {{ $jadwal->tanggal_berikutnya->translatedFormat('d F Y') }}</p>
                            <div class="flex flex-wrap gap-3 pt-1 text-xs font-medium border-t border-slate-100">
                                <button type="button" wire:click="jalankanSekarang({{ $jadwal->id }})" class="text-emerald-700">Jalankan</button>
                                <button type="button" wire:click="toggleAktif({{ $jadwal->id }})" class="text-amber-700">{{ $jadwal->is_active ? 'Jeda' : 'Aktifkan' }}</button>
                                <button type="button" wire:click="bukaModalEdit({{ $jadwal->id }})" class="text-[#0F172A]">Edit</button>
                                <button type="button" wire:click="bukaModalHapus({{ $jadwal->id }})" class="text-rose-700">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.table>

            @if ($jadwals->hasPages())
                <div class="px-5 py-4 border-t border-slate-200/80">{{ $jadwals->links() }}</div>
            @endif
        @endif
    </x-ui.card>

    <x-ui.modal name="modal-form-berulang" :title="$editingId ? 'Edit Jadwal Invoice' : 'Buat Jadwal Invoice Berulang'" maxWidth="xl">
        <form wire:submit="simpan" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form.input label="Nama Jadwal" name="judul" wire:model="judul" placeholder="Contoh: Retainer Bulanan" required />
                <x-form.select label="Klien" name="klien_id" wire:model="klien_id">
                    <option value="">-- Pilih Klien --</option>
                    @foreach ($daftarKlien as $k)
                        <option value="{{ $k->id }}">{{ $k->nama }}</option>
                    @endforeach
                </x-form.select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form.select label="Frekuensi" name="frekuensi" wire:model="frekuensi">
                    <option value="bulanan">Bulanan</option>
                    <option value="mingguan">Mingguan</option>
                </x-form.select>
                <x-form.input label="Tanggal Mulai / Berikutnya" name="tanggal_berikutnya" type="date" wire:model="tanggal_berikutnya" required />
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-[#0F172A]">Item Tagihan</span>
                    <button type="button" wire:click="tambahItem" class="text-xs font-semibold text-[#0F172A] hover:underline cursor-pointer">+ Tambah Baris</button>
                </div>
                @foreach ($items as $idx => $item)
                    <div wire:key="rec-item-{{ $idx }}" class="grid grid-cols-12 gap-2 items-end">
                        <div class="col-span-5">
                            <x-form.input name="items.{{ $idx }}.deskripsi" wire:model="items.{{ $idx }}.deskripsi" placeholder="Deskripsi" required />
                        </div>
                        <div class="col-span-2">
                            <x-form.input name="items.{{ $idx }}.jumlah" type="number" step="0.01" min="0.01" wire:model="items.{{ $idx }}.jumlah" class="tabular-nums" />
                        </div>
                        <div class="col-span-2">
                            <x-form.input name="items.{{ $idx }}.satuan" wire:model="items.{{ $idx }}.satuan" placeholder="paket" />
                        </div>
                        <div class="col-span-2">
                            <x-form.input name="items.{{ $idx }}.harga_satuan" type="number" min="0" wire:model="items.{{ $idx }}.harga_satuan" class="tabular-nums" />
                        </div>
                        <div class="col-span-1 text-right pb-2">
                            @if (count($items) > 1)
                                <button type="button" wire:click="hapusItem({{ $idx }})" class="text-xs text-rose-600 cursor-pointer">&times;</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-[#0F172A] cursor-pointer">
                <input type="checkbox" wire:model="otomatis_terbit" class="rounded border-slate-300 text-[#0F172A]">
                <span>Langsung terbitkan invoice (jika tidak dicentang, disimpan sebagai Draf)</span>
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-form-berulang')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan Jadwal</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal name="modal-hapus-berulang" title="Hapus Jadwal">
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Yakin ingin menghapus jadwal invoice berulang ini?</p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-hapus-berulang')">Batal</x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="konfirmasiHapus">Hapus</x-ui.button>
            </div>
        </div>
    </x-ui.modal>
</div>
