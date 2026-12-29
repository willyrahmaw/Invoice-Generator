<div>
    <x-layout.content-header
        title="Sistem & Banner"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Sistem & Banner'],
        ]"
    />

    <div class="space-y-6">
        <!-- Info Penyimpanan & Antrean -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
            <x-ui.info-box label="Antrean Menunggu" :value="number_format($jobsPending, 0, ',', '.')">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>

            <x-ui.info-box label="Antrean Gagal" :value="number_format($failedJobs->count(), 0, ',', '.')" :tone="$failedJobs->isNotEmpty() ? 'rose' : 'emerald'">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>

            <x-ui.info-box label="Penyimpanan Upload" :value="$ukuranStorageMb . ' MB'" :sublabel="$jumlahFileStorage . ' file (logo & TTD)'">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>
        </div>

        <!-- Pengumuman / Banner Sistem -->
        <x-ui.card title="Pengumuman Sistem (Banner)" subtitle="Ditampilkan di bagian atas dashboard Pemilik Usaha jika diaktifkan">
            <form wire:submit="simpanPengumuman" class="space-y-4 max-w-2xl">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <x-form.input
                            label="Judul Pengumuman"
                            name="judul"
                            wire:model="judul"
                            placeholder="Contoh: Pemeliharaan Terjadwal"
                            required
                        />
                    </div>
                    <x-form.select label="Tipe Banner" name="tipe" wire:model="tipe">
                        <option value="info">Informasi</option>
                        <option value="warning">Peringatan</option>
                    </x-form.select>
                </div>

                <x-form.textarea
                    label="Isi Pesan"
                    name="pesan"
                    wire:model="pesan"
                    placeholder="Tulis pesan singkat untuk seluruh pemilik usaha..."
                    required
                />

                <label class="inline-flex items-center gap-2 text-sm text-[#0F172A] cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-[#0F172A] focus:ring-[#0F172A]">
                    <span>Aktifkan banner pengumuman sekarang</span>
                </label>

                <div>
                    <x-ui.button type="submit" wire:loading.attr="disabled">
                        Simpan Pengumuman
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <!-- Antrean Gagal -->
        <x-ui.card title="Antrean Gagal (Failed Jobs)" subtitle="10 antrean gagal terakhir" :padding="false">
            @if ($failedJobs->isEmpty())
                <x-ui.empty-state
                    title="Tidak ada antrean gagal"
                    description="Semua tugas latar belakang (email & notifikasi) berjalan lancar."
                />
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">UUID</th>
                        <th class="px-5 py-3.5">Antrean</th>
                        <th class="px-5 py-3.5">Waktu Gagal</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($failedJobs as $job)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($job->uuid, 16) }}</td>
                            <td class="px-5 py-3.5 text-sm">{{ $job->queue }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $job->failed_at }}</td>
                            <td class="px-5 py-3.5 text-right space-x-3 text-xs font-semibold">
                                <button type="button" wire:click="retryJob('{{ $job->uuid }}')" class="text-[#0F172A] hover:underline cursor-pointer">
                                    Coba Ulang
                                </button>
                                <button type="button" wire:click="hapusFailedJob('{{ $job->uuid }}')" class="text-rose-700 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($failedJobs as $job)
                            <div class="p-4 space-y-2 text-xs">
                                <p class="font-mono text-slate-700">{{ $job->uuid }}</p>
                                <p class="text-slate-500">{{ $job->failed_at }}</p>
                                <div class="flex gap-3 font-semibold">
                                    <button type="button" wire:click="retryJob('{{ $job->uuid }}')" class="text-[#0F172A]">Coba Ulang</button>
                                    <button type="button" wire:click="hapusFailedJob('{{ $job->uuid }}')" class="text-rose-700">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>
</div>
