@php
    use Illuminate\Support\Str;
@endphp

<div>
    <x-layout.content-header
        title="Produk & Jasa"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Produk & Jasa'],
        ]"
    />

    <x-ui.card :padding="false">
        <x-slot:actions>
            <x-ui.button type="button" size="sm" wire:click="bukaModalTambah">
                + Tambah Produk/Jasa
            </x-ui.button>
        </x-slot:actions>

        <div class="p-4 sm:p-5 border-b border-slate-200/80">
            <input
                type="search"
                wire:model.live.debounce.300ms="cari"
                placeholder="Cari nama produk atau jasa..."
                class="w-full sm:max-w-md rounded-[10px] border border-slate-300 bg-white px-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0F172A]/20 focus:border-[#0F172A]"
            >
        </div>

        @if ($produks->isEmpty())
            <x-ui.empty-state
                title="Belum ada produk atau jasa"
                description="Simpan item yang sering Anda tagihkan agar pembuatan invoice jauh lebih cepat."
            >
                <x-slot:action>
                    <x-ui.button type="button" size="sm" wire:click="bukaModalTambah">
                        Tambah Item Pertama
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table>
                <x-slot:head>
                    <th class="px-5 py-3.5">Nama Produk / Jasa</th>
                    <th class="px-5 py-3.5">Satuan</th>
                    <th class="px-5 py-3.5 text-right">Harga Default</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </x-slot:head>

                @foreach ($produks as $produk)
                    <tr wire:key="prod-row-{{ $produk->id }}" class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-[#0F172A]">{{ $produk->nama }}</div>
                            @if ($produk->deskripsi)
                                <div class="text-xs text-slate-500">{{ $produk->deskripsi }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $produk->satuan ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-right font-semibold text-[#0F172A] tabular-nums">
                            {{ Str::rupiah($produk->harga_satuan) }}
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-3 text-xs font-medium">
                                <button type="button" wire:click="bukaModalEdit({{ $produk->id }})" class="text-[#0F172A] hover:underline cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="bukaModalHapus({{ $produk->id }})" class="text-rose-700 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($produks as $produk)
                        <div wire:key="prod-mob-{{ $produk->id }}" class="p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-sm text-[#0F172A]">{{ $produk->nama }}</span>
                                <span class="font-bold text-sm text-[#0F172A] tabular-nums">{{ Str::rupiah($produk->harga_satuan) }}</span>
                            </div>
                            <p class="text-xs text-slate-500">Satuan: {{ $produk->satuan ?? '-' }}</p>
                            <div class="flex gap-4 pt-1 text-xs font-medium border-t border-slate-100">
                                <button type="button" wire:click="bukaModalEdit({{ $produk->id }})" class="text-[#0F172A]">Edit</button>
                                <button type="button" wire:click="bukaModalHapus({{ $produk->id }})" class="text-rose-700">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.table>

            @if ($produks->hasPages())
                <div class="px-5 py-4 border-t border-slate-200/80">
                    {{ $produks->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>

    <x-ui.modal name="modal-form-produk" :title="$editingId ? 'Edit Produk / Jasa' : 'Tambah Produk / Jasa'">
        <form wire:submit="simpan" class="space-y-4">
            <x-form.input
                label="Nama Produk / Jasa"
                name="nama"
                wire:model="nama"
                placeholder="Contoh: Jasa Pembuatan Website"
                required
            />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form.input
                    label="Satuan"
                    name="satuan"
                    wire:model="satuan"
                    placeholder="paket / jam / pcs"
                />
                <x-form.input
                    label="Harga Satuan (Rp)"
                    name="harga_satuan"
                    type="number"
                    min="0"
                    wire:model="harga_satuan"
                    class="tabular-nums"
                    required
                />
            </div>
            <x-form.textarea
                label="Catatan Singkat (Opsional)"
                name="deskripsi"
                wire:model="deskripsi"
                placeholder="Keterangan tambahan"
            />
            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-form-produk')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit">
                    Simpan
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal name="modal-hapus-produk" title="Hapus Produk / Jasa">
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Yakin ingin menghapus item ini dari katalog?</p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-hapus-produk')">
                    Batal
                </x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="konfirmasiHapus">
                    Hapus
                </x-ui.button>
            </div>
        </div>
    </x-ui.modal>
</div>
