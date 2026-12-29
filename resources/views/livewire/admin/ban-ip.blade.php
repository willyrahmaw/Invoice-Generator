<div>
    <x-layout.content-header
        title="IP Terblokir (Ban IP)"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Panel Admin', 'url' => route('admin.panel')],
            ['label' => 'IP Terblokir'],
        ]"
    />

    <!-- Ringkasan IP Terblokir -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5 mb-6">
        <x-ui.info-box
            label="Total IP Terblokir"
            :value="number_format($ringkasan['total'], 0, ',', '.')"
            sublabel="Aktif diblokir sistem"
            tone="rose"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Serangan Scripting"
            :value="number_format($ringkasan['scripting'], 0, ',', '.')"
            sublabel="XSS, SQLi, Scanner & Bot"
            tone="amber"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Spam Pendaftaran"
            :value="number_format($ringkasan['register'], 0, ',', '.')"
            sublabel="> 3x register berturut-turut"
            tone="navy"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Ban Manual Admin"
            :value="number_format($ringkasan['manual'], 0, ',', '.')"
            sublabel="Ditambahkan oleh admin"
            tone="emerald"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>
    </div>

    <!-- Form Ban IP Manual -->
    <div class="mb-6">
        <x-ui.card title="+ Blokir IP Manual" subtitle="Tambahkan alamat IP tertentu secara manual ke daftar blokir">
            <form wire:submit="banManual" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                <div class="sm:col-span-4">
                    <x-form.input
                        label="Alamat IP"
                        name="ipBaru"
                        wire:model="ipBaru"
                        placeholder="Contoh: 103.21.45.67"
                        class="font-mono"
                    />
                </div>
                <div class="sm:col-span-6">
                    <x-form.input
                        label="Alasan Pemblokiran"
                        name="alasanBaru"
                        wire:model="alasanBaru"
                        placeholder="Contoh: Terindikasi brute force atau scraping"
                    />
                </div>
                <div class="sm:col-span-2 sm:pt-7">
                    <x-ui.button type="submit" variant="danger" class="w-full" wire:loading.attr="disabled">
                        Ban IP
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    <!-- Daftar IP Terblokir -->
    <x-ui.card title="Daftar IP Terblokir" subtitle="Klik Unban IP untuk membuka kembali akses alamat IP yang diblokir" :padding="false">
        <div class="p-4 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-slate-50/40 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="cari"
                    placeholder="Cari alamat IP, alasan, atau User-Agent..."
                    class="w-full rounded-[10px] border border-slate-300 bg-white pl-10 pr-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8]"
                >
            </div>
            <div class="sm:w-56">
                <x-form.select
                    wire:model.live="filterSumber"
                    aria-label="Filter sumber ban"
                    placeholder="Cari sumber..."
                >
                    <option value="">Semua Sumber</option>
                    <option value="scripting_attack">Serangan Scripting</option>
                    <option value="register_abuse">Spam Pendaftaran</option>
                    <option value="manual">Manual Admin</option>
                </x-form.select>
            </div>
        </div>

        <div wire:loading.flex wire:target="cari,filterSumber" class="p-5">
            <x-ui.skeleton :lines="4" class="w-full" />
        </div>

        <div wire:loading.remove wire:target="cari,filterSumber">
            @if ($bannedIps->isEmpty())
                <x-ui.empty-state
                    title="Tidak ada IP yang diblokir"
                    description="IP yang melakukan serangan scripting atau > 3x pendaftaran berturut-turut akan otomatis masuk ke daftar ini."
                />
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Waktu Ban</th>
                        <th class="px-5 py-3.5">IP Address</th>
                        <th class="px-5 py-3.5">Sumber</th>
                        <th class="px-5 py-3.5">Alasan &amp; User-Agent</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($bannedIps as $ban)
                        <tr wire:key="ban-row-{{ $ban->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3 text-xs text-slate-600 whitespace-nowrap tabular-nums">
                                {{ $ban->banned_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 font-mono text-xs font-semibold">
                                    {{ $ban->ip_address }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-medium">
                                    {{ $ban->sumber }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-700">
                                <p class="font-medium">{{ $ban->alasan }}</p>
                                @if ($ban->user_agent)
                                    <p class="text-[11px] text-slate-400 truncate max-w-[320px]" title="{{ $ban->user_agent }}">{{ $ban->user_agent }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <x-ui.button type="button" variant="secondary" size="sm" wire:click="unbanIp({{ $ban->id }})">
                                    Unban IP
                                </x-ui.button>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($bannedIps as $ban)
                            <div wire:key="ban-mob-{{ $ban->id }}" class="p-4 space-y-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-semibold text-rose-700">{{ $ban->ip_address }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ $ban->sumber }}</span>
                                </div>
                                <p class="text-slate-700">{{ $ban->alasan }}</p>
                                <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                                    <span class="text-slate-400 tabular-nums">{{ $ban->banned_at?->timezone('Asia/Jakarta')->format('d/m H:i') }}</span>
                                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="unbanIp({{ $ban->id }})">
                                        Unban IP
                                    </x-ui.button>
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>

                @if ($bannedIps->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200/80">
                        {{ $bannedIps->links() }}
                    </div>
                @endif
            @endif
        </div>
    </x-ui.card>
</div>
