<div>
    <x-layout.content-header
        title="Log Pengunjung & IP"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Panel Admin', 'url' => route('admin.panel')],
            ['label' => 'Log Pengunjung'],
        ]"
    />

    <!-- Ringkasan Statistik Visitor -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5 mb-6">
        <x-ui.info-box
            label="Kunjungan Hari Ini"
            :value="number_format($ringkasan['kunjungan_hari_ini'], 0, ',', '.')"
            sublabel="Total hit halaman hari ini"
            tone="navy"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="IP Unik Hari Ini"
            :value="number_format($ringkasan['ip_unik_hari_ini'], 0, ',', '.')"
            sublabel="Pengunjung unik hari ini"
            tone="emerald"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Total Kunjungan"
            :value="number_format($ringkasan['total_kunjungan'], 0, ',', '.')"
            sublabel="Semua log tercatat"
            tone="amber"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="IP Terblokir (Banned)"
            :value="number_format($ringkasan['total_ip_diblokir'], 0, ',', '.')"
            sublabel="Kelola di halaman Ban IP"
            tone="rose"
            :href="route('admin.ban-ip')"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>
    </div>

    <x-ui.card title="Daftar Kunjungan Pengunjung" subtitle="Menangkap IP address, perangkat, browser, halaman tujuan, dan User-Agent" :padding="false">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button type="button" variant="secondary" size="sm" wire:click="eksporCsv">
                    Ekspor CSV
                </x-ui.button>
                <x-ui.button type="button" variant="secondary" size="sm" wire:click="bersihkanLogLama">
                    Bersihkan (&gt; 30 Hari)
                </x-ui.button>
            </div>
        </x-slot:actions>

        <div class="p-4 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-slate-50/40 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="cari"
                    placeholder="Cari IP address, path URL, browser, user, atau User-Agent..."
                    class="w-full rounded-[10px] border border-slate-300 bg-white pl-10 pr-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8]"
                >
            </div>
            <div class="sm:w-52">
                <x-form.select
                    wire:model.live="filterPerangkat"
                    aria-label="Filter perangkat"
                    placeholder="Cari perangkat..."
                >
                    <option value="">Semua Perangkat</option>
                    <option value="Desktop">Desktop</option>
                    <option value="Mobile">Mobile</option>
                    <option value="Tablet">Tablet</option>
                    <option value="Bot">Bot</option>
                    <option value="Lainnya">Lainnya</option>
                </x-form.select>
            </div>
        </div>

        <div wire:loading.flex wire:target="cari,filterPerangkat" class="p-5">
            <x-ui.skeleton :lines="4" class="w-full" />
        </div>

        <div wire:loading.remove wire:target="cari,filterPerangkat">
            @if ($logs->isEmpty())
                <x-ui.empty-state
                    title="Belum ada log pengunjung"
                    description="Kunjungan halaman web akan tercatat otomatis di sini beserta IP dan User-Agent."
                />
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">IP Address</th>
                        <th class="px-5 py-3.5">Perangkat &amp; Browser</th>
                        <th class="px-5 py-3.5">Halaman</th>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">User-Agent</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($logs as $log)
                        <tr wire:key="vis-row-{{ $log->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3 text-xs text-slate-600 whitespace-nowrap tabular-nums">
                                {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-mono text-xs font-semibold">
                                    {{ $log->ip_address }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs whitespace-nowrap">
                                <span class="font-semibold text-[#0F172A]">{{ $log->perangkat }}</span>
                                <span class="text-slate-500 block">{{ $log->browser }} • {{ $log->platform }}</span>
                            </td>
                            <td class="px-5 py-3 text-xs font-mono text-[#1D4ED8] max-w-[200px] truncate" title="{{ $log->url }}">
                                {{ $log->path }}
                            </td>
                            <td class="px-5 py-3 text-xs whitespace-nowrap">
                                @if ($log->user)
                                    <span class="font-semibold text-[#0F172A]">{{ $log->user->name }}</span>
                                @else
                                    <span class="text-slate-400 italic">Tamu</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-[11px] text-slate-500 max-w-[260px] truncate" title="{{ $log->user_agent }}">
                                {{ $log->user_agent ?: '-' }}
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap text-xs">
                                @if (in_array($log->ip_address, $daftarIpTerblokir, true))
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-semibold">Diblokir</span>
                                @else
                                    <button type="button" wire:click="banIp('{{ $log->ip_address }}')" class="text-rose-700 hover:underline font-medium cursor-pointer">
                                        Ban IP
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($logs as $log)
                            <div wire:key="vis-mob-{{ $log->id }}" class="p-4 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-semibold text-[#0F172A]">{{ $log->ip_address }}</span>
                                    <span class="text-slate-500 tabular-nums">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m H:i') }}</span>
                                </div>
                                <p class="font-mono text-[#1D4ED8] truncate">{{ $log->path }}</p>
                                <p class="text-slate-600">{{ $log->perangkat }} • {{ $log->browser }} • {{ $log->platform }}</p>
                                <p class="text-[11px] text-slate-400 truncate">{{ $log->user_agent ?: '-' }}</p>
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
        </div>
    </x-ui.card>
</div>
