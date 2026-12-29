<div>
    <x-layout.content-header
        title="Kelola Pengguna"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Kelola Pengguna'],
        ]"
    />

    <!-- Statistik Ringkas -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5 mb-6">
        <x-ui.info-box label="Total Pemilik Usaha" :value="number_format($totalPengguna, 0, ',', '.')">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box label="Total Usaha Terdaftar" :value="number_format($totalUsaha, 0, ',', '.')" tone="emerald">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box label="Total Invoice Terbit" :value="number_format($totalInvoiceTerbit, 0, ',', '.')" tone="amber">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>
    </div>

    <x-ui.card title="Daftar Pengguna" subtitle="Kelola akses akun pemilik usaha (read-only terhadap data usaha)" :padding="false">
        <x-slot:actions>
            <x-ui.button type="button" variant="secondary" size="sm" wire:click="eksporCsv">
                Ekspor CSV
            </x-ui.button>
        </x-slot:actions>

        <div class="p-4 sm:p-5 border-b border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input
                type="search"
                wire:model.live.debounce.300ms="cari"
                placeholder="Cari nama, email, atau usaha..."
                class="w-full rounded-[10px] border border-slate-300 bg-white px-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0F172A]/20 focus:border-[#0F172A]"
            >

            <x-form.select
                wire:model.live="filterAktif"
                aria-label="Filter status akun"
                placeholder="Cari status akun..."
            >
                <option value="">Semua Status Akun</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
            </x-form.select>

            <x-form.select
                wire:model.live="filterVerifikasi"
                aria-label="Filter status verifikasi"
                placeholder="Cari verifikasi..."
            >
                <option value="">Semua Verifikasi Email</option>
                <option value="terverifikasi">Terverifikasi</option>
                <option value="belum">Belum Verifikasi</option>
            </x-form.select>

            <x-form.select
                wire:model.live="filterOnboarding"
                aria-label="Filter status onboarding"
                placeholder="Cari onboarding..."
            >
                <option value="">Semua Onboarding</option>
                <option value="sudah">Sudah Onboarding</option>
                <option value="belum">Belum Onboarding</option>
            </x-form.select>
        </div>

        <div wire:loading.flex wire:target="cari,filterAktif,filterVerifikasi,filterOnboarding" class="p-5">
            <x-ui.skeleton :lines="4" class="w-full" />
        </div>

        <div wire:loading.remove wire:target="cari,filterAktif,filterVerifikasi,filterOnboarding">
            @if (count($selectedIds) > 0)
                <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs font-semibold text-[#0F172A] tabular-nums">
                        {{ count($selectedIds) }} pengguna dipilih
                    </span>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="button" size="sm" variant="danger" wire:click="bukaBulkNonaktif">
                            Nonaktifkan Terpilih
                        </x-ui.button>
                        <x-ui.button type="button" size="sm" variant="secondary" wire:click="bulkAktifkan">
                            Aktifkan Terpilih
                        </x-ui.button>
                        <x-ui.button type="button" size="sm" variant="secondary" wire:click="bulkKirimVerifikasi">
                            Kirim Verifikasi
                        </x-ui.button>
                    </div>
                </div>
            @endif

            @if ($penggunas->isEmpty())
                <x-ui.empty-state
                    title="Tidak ada pengguna ditemukan"
                    description="Coba ubah kata kunci pencarian atau filter."
                />
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-4 py-3.5 w-10">
                            <input type="checkbox" wire:model.live="selectAll" aria-label="Pilih semua pengguna" class="rounded border-slate-300 text-[#0F172A] focus:ring-[#0F172A]">
                        </th>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">Usaha</th>
                        <th class="px-5 py-3.5">Verifikasi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($penggunas as $pengguna)
                        <tr wire:key="adm-usr-{{ $pengguna->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3.5">
                                <input type="checkbox" wire:model.live="selectedIds" value="{{ $pengguna->id }}" aria-label="Pilih {{ $pengguna->name }}" class="rounded border-slate-300 text-[#0F172A] focus:ring-[#0F172A]">
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#0F172A]">{{ $pengguna->name }}</div>
                                <div class="text-xs text-slate-500">{{ $pengguna->email }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">
                                {{ $pengguna->usaha?->nama_usaha ?? 'Belum onboarding' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge-status
                                    :tone="$pengguna->email_verified_at ? 'emerald' : 'amber'"
                                    :label="$pengguna->email_verified_at ? 'Terverifikasi' : 'Belum'"
                                />
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge-status
                                    :tone="$pengguna->is_active ? 'emerald' : 'rose'"
                                    :label="$pengguna->is_active ? 'Aktif' : 'Nonaktif'"
                                />
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-3 text-xs font-semibold">
                                    <button type="button" wire:click="bukaDetail({{ $pengguna->id }})" class="text-[#0F172A] hover:underline cursor-pointer">
                                        Detail
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="bukaKonfirmasiStatus({{ $pengguna->id }})"
                                        class="cursor-pointer {{ $pengguna->is_active ? 'text-rose-700 hover:underline' : 'text-emerald-700 hover:underline' }}"
                                    >
                                        {{ $pengguna->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($penggunas as $pengguna)
                            <div wire:key="adm-mob-{{ $pengguna->id }}" class="p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-2 font-semibold text-sm text-[#0F172A]">
                                        <input type="checkbox" wire:model.live="selectedIds" value="{{ $pengguna->id }}" class="rounded border-slate-300 text-[#0F172A]">
                                        <span>{{ $pengguna->name }}</span>
                                    </label>
                                    <x-ui.badge-status
                                        :tone="$pengguna->is_active ? 'emerald' : 'rose'"
                                        :label="$pengguna->is_active ? 'Aktif' : 'Nonaktif'"
                                    />
                                </div>
                                <p class="text-xs text-slate-600">{{ $pengguna->email }}</p>
                                <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-xs font-semibold">
                                    <span class="text-slate-500 font-normal">{{ $pengguna->usaha?->nama_usaha ?? 'Belum onboarding' }}</span>
                                    <div class="flex gap-3">
                                        <button type="button" wire:click="bukaDetail({{ $pengguna->id }})" class="text-[#0F172A]">Detail</button>
                                        <button type="button" wire:click="bukaKonfirmasiStatus({{ $pengguna->id }})" class="{{ $pengguna->is_active ? 'text-rose-700' : 'text-emerald-700' }}">
                                            {{ $pengguna->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>

                @if ($penggunas->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200/80">
                        {{ $penggunas->links() }}
                    </div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <!-- Modal Detail Pengguna (Read-Only + Support Tools) -->
    <x-ui.modal name="modal-detail-pengguna" title="Detail Pengguna" maxWidth="lg">
        @if ($detailPengguna)
            <div class="space-y-4 text-sm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-[10px] bg-slate-50 border border-slate-200/80">
                    <div>
                        <p class="text-xs text-slate-500">Nama</p>
                        <p class="font-semibold text-[#0F172A]">{{ $detailPengguna['name'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Email</p>
                        <p class="font-medium text-[#0F172A]">{{ $detailPengguna['email'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Usaha</p>
                        <p class="font-medium text-[#0F172A]">{{ $detailPengguna['nama_usaha'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Login Terakhir</p>
                        <p class="font-medium text-[#0F172A]">{{ $detailPengguna['last_login_at'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Terdaftar Sejak</p>
                        <p class="font-medium text-[#0F172A]">{{ $detailPengguna['created_at'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Verifikasi Email</p>
                        <p class="font-medium text-[#0F172A]">{{ $detailPengguna['email_verified_at'] ?? 'Belum terverifikasi' }}</p>
                    </div>
                </div>

                @if (! $detailPengguna['is_active'] && $detailPengguna['alasan_nonaktif'])
                    <div class="p-3 rounded-[10px] bg-rose-50 border border-rose-200 text-xs text-rose-800">
                        <strong>Alasan Nonaktif:</strong> {{ $detailPengguna['alasan_nonaktif'] }}
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-center">
                    <div class="p-2.5 rounded-[10px] border border-slate-200">
                        <p class="text-[11px] text-slate-500">Klien</p>
                        <p class="font-bold text-[#0F172A] tabular-nums">{{ $detailPengguna['jumlah_klien'] }}</p>
                    </div>
                    <div class="p-2.5 rounded-[10px] border border-slate-200">
                        <p class="text-[11px] text-slate-500">Draf</p>
                        <p class="font-bold text-[#0F172A] tabular-nums">{{ $detailPengguna['inv_draf'] }}</p>
                    </div>
                    <div class="p-2.5 rounded-[10px] border border-slate-200">
                        <p class="text-[11px] text-slate-500">Belum Bayar</p>
                        <p class="font-bold text-amber-700 tabular-nums">{{ $detailPengguna['inv_belum'] }}</p>
                    </div>
                    <div class="p-2.5 rounded-[10px] border border-slate-200">
                        <p class="text-[11px] text-slate-500">Lunas</p>
                        <p class="font-bold text-emerald-700 tabular-nums">{{ $detailPengguna['inv_lunas'] }}</p>
                    </div>
                    <div class="p-2.5 rounded-[10px] border border-slate-200">
                        <p class="text-[11px] text-slate-500">Batal</p>
                        <p class="font-bold text-slate-600 tabular-nums">{{ $detailPengguna['inv_batal'] }}</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-2">
                        @if (! $detailPengguna['email_verified_at'])
                            <x-ui.button type="button" variant="secondary" size="sm" wire:click="kirimUlangVerifikasi({{ $detailPengguna['id'] }})">
                                Kirim Ulang Verifikasi
                            </x-ui.button>
                        @endif
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="kirimResetPassword({{ $detailPengguna['id'] }})">
                            Kirim Reset Password
                        </x-ui.button>
                    </div>
                    <x-ui.button type="button" size="sm" x-on:click="$dispatch('close-modal', 'modal-detail-pengguna')">
                        Tutup
                    </x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.modal>

    <!-- Modal Konfirmasi Bulk Nonaktif -->
    <x-ui.modal name="modal-bulk-nonaktif" title="Nonaktifkan Akun Massal">
        <form wire:submit="konfirmasiBulkNonaktif" class="space-y-4">
            <p class="text-sm text-slate-600">
                Anda akan menonaktifkan <strong class="tabular-nums">{{ count($selectedIds) }}</strong> akun terpilih sekaligus. Semua sesi aktif dan tautan publik invoice mereka akan dimatikan.
            </p>
            <x-form.input
                label="Alasan Penonaktifan (Opsional)"
                name="bulkAlasan"
                wire:model="bulkAlasan"
                placeholder="Contoh: Gelombang akun spam"
            />
            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-bulk-nonaktif')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="danger">
                    Nonaktifkan Semua
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <!-- Modal Konfirmasi Nonaktifkan/Aktifkan Akun -->
    <x-ui.modal name="modal-konfirmasi-status" title="Konfirmasi Status Akun">
        @php
            $targetUser = $selectedUserId ? \App\Models\User::find($selectedUserId) : null;
        @endphp
        @if ($targetUser)
            <form wire:submit="konfirmasiToggleStatus" class="space-y-4">
                <p class="text-sm text-slate-600">
                    @if ($targetUser->is_active)
                        Menonaktifkan <strong>{{ $targetUser->name }}</strong> akan langsung mengakhiri sesinya dan mematikan semua tautan publik invoice miliknya.
                    @else
                        Aktifkan kembali akun <strong>{{ $targetUser->name }}</strong>?
                    @endif
                </p>

                @if ($targetUser->is_active)
                    <x-form.input
                        label="Alasan Penonaktifan (Opsional)"
                        name="alasanNonaktif"
                        wire:model="alasanNonaktif"
                        placeholder="Contoh: Aktivitas mencurigakan / permintaan pemilik"
                    />
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-konfirmasi-status')">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" :variant="$targetUser->is_active ? 'danger' : 'primary'">
                        {{ $targetUser->is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}
                    </x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.modal>
</div>
