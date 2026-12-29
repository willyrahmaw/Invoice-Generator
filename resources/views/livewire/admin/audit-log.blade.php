<div>
    <x-layout.content-header
        title="Log Aktivitas & Admin"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Log Aktivitas & Admin'],
        ]"
    />

    <div class="space-y-6">
        <x-ui.card title="Log Aktivitas Super Admin" subtitle="Rekaman seluruh aksi penting yang dilakukan oleh administrator" :padding="false">
            <div class="p-4 sm:p-5 border-b border-slate-200/80 flex flex-col sm:flex-row gap-3">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="cari"
                    placeholder="Cari admin, target pengguna, atau catatan..."
                    class="flex-1 rounded-[10px] border border-slate-300 bg-white px-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0F172A]/20 focus:border-[#0F172A]"
                >
                <div class="sm:w-56">
                    <x-form.select
                        wire:model.live="filterAksi"
                        aria-label="Filter jenis aksi"
                        placeholder="Cari jenis aksi..."
                    >
                        <option value="">Semua Aksi</option>
                        <option value="nonaktifkan_akun">Nonaktifkan Akun</option>
                        <option value="aktifkan_akun">Aktifkan Akun</option>
                        <option value="bulk_nonaktifkan_akun">Nonaktifkan Massal</option>
                        <option value="bulk_aktifkan_akun">Aktifkan Massal</option>
                        <option value="bulk_kirim_verifikasi">Kirim Verifikasi Massal</option>
                        <option value="kirim_ulang_verifikasi">Kirim Ulang Verifikasi</option>
                        <option value="kirim_reset_password">Kirim Reset Password</option>
                        <option value="ubah_pengumuman">Ubah Pengumuman</option>
                        <option value="retry_job">Coba Ulang Antrean</option>
                    </x-form.select>
                </div>
            </div>

            @if ($logs->isEmpty())
                <x-ui.empty-state
                    title="Belum ada log aktivitas"
                    description="Aktivitas admin seperti menonaktifkan akun atau mengubah pengumuman akan tercatat di sini."
                />
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Admin</th>
                        <th class="px-5 py-3.5">Aksi</th>
                        <th class="px-5 py-3.5">Target</th>
                        <th class="px-5 py-3.5">Catatan</th>
                    </x-slot:head>

                    @foreach ($logs as $log)
                        <tr wire:key="log-{{ $log->id }}" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap tabular-nums">
                                {{ $log->created_at?->translatedFormat('d M Y H:i') }}
                            </td>
                            <td class="px-5 py-3.5 font-medium text-[#0F172A]">
                                {{ $log->admin?->name ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge-status tone="slate" :label="$log->labelAksi()" />
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">
                                {{ $log->targetUser?->email ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                {{ $log->catatan ?? '-' }}
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($logs as $log)
                            <div wire:key="log-mob-{{ $log->id }}" class="p-4 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <x-ui.badge-status tone="slate" :label="$log->labelAksi()" />
                                    <span class="text-xs text-slate-500 tabular-nums">{{ $log->created_at?->translatedFormat('d M Y H:i') }}</span>
                                </div>
                                <p class="text-xs text-[#0F172A] font-medium">
                                    {{ $log->admin?->name ?? '-' }} → {{ $log->targetUser?->email ?? '-' }}
                                </p>
                                @if ($log->catatan)
                                    <p class="text-xs text-slate-600">{{ $log->catatan }}</p>
                                @endif
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>

                @if ($logs->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200/80">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </x-ui.card>

        <!-- Daftar Akun Super Admin (Read-Only) -->
        <x-ui.card title="Daftar Akun Super Admin" subtitle="Penambahan akun Super Admin dilakukan melalui perintah artisan: php artisan admin:buat" :padding="false">
            <x-ui.table>
                <x-slot:head>
                    <th class="px-5 py-3.5">Nama</th>
                    <th class="px-5 py-3.5">Email</th>
                    <th class="px-5 py-3.5">Login Terakhir</th>
                    <th class="px-5 py-3.5">Status</th>
                </x-slot:head>

                @foreach ($superAdmins as $adm)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3.5 font-semibold text-[#0F172A]">{{ $adm->name }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $adm->email }}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-600">
                            {{ $adm->last_login_at?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}
                        </td>
                        <td class="px-5 py-3.5">
                            <x-ui.badge-status
                                :tone="$adm->is_active ? 'emerald' : 'rose'"
                                :label="$adm->is_active ? 'Aktif' : 'Nonaktif'"
                            />
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($superAdmins as $adm)
                        <div class="p-4 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-sm text-[#0F172A]">{{ $adm->name }}</span>
                                <x-ui.badge-status :tone="$adm->is_active ? 'emerald' : 'rose'" :label="$adm->is_active ? 'Aktif' : 'Nonaktif'" />
                            </div>
                            <p class="text-xs text-slate-600">{{ $adm->email }}</p>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.table>
        </x-ui.card>
    </div>
</div>
