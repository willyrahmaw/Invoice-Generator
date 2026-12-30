import Chart from 'chart.js/auto';

window.Chart = Chart;

window.searchableSelect = function () {
    return {
        open: false,
        search: '',
        options: [],
        selectedValue: '',
        selectedLabel: '-- Pilih --',
        highlightedIndex: 0,
        _observer: null,

        init() {
            this.syncFromNative();

            this._observer = new MutationObserver(() => {
                this.syncFromNative();
            });
            this._observer.observe(this.$refs.native, {
                childList: true,
                subtree: true,
                attributes: true,
            });

            this.$refs.native.addEventListener('change', () => {
                this.syncFromNative();
            });
            this.$refs.native.addEventListener('input', () => {
                this.syncFromNative();
            });

            // Sinkronkan ulang setelah Livewire selesai update DOM
            document.addEventListener('livewire:navigated', () => this.syncFromNative());
            setTimeout(() => this.syncFromNative(), 50);
        },

        destroy() {
            if (this._observer) {
                this._observer.disconnect();
            }
        },

        syncFromNative() {
            const sel = this.$refs.native;
            if (!sel) return;

            this.options = Array.from(sel.options).map((opt) => ({
                value: opt.value,
                label: (opt.textContent || '').trim(),
                disabled: opt.disabled,
            }));

            this.selectedValue = sel.value;
            const found = this.options.find((o) => o.value === this.selectedValue);
            this.selectedLabel = found ? found.label : (this.options[0]?.label || '-- Pilih --');
        },

        get filteredOptions() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter((o) => o.label.toLowerCase().includes(q));
        },

        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.syncFromNative();
                this.search = '';
                this.highlightedIndex = Math.max(
                    0,
                    this.filteredOptions.findIndex((o) => o.value === this.selectedValue)
                );
                this.$nextTick(() => {
                    this.$refs.searchInput?.focus();
                });
            }
        },

        close() {
            this.open = false;
            this.search = '';
        },

        selectOption(opt) {
            if (opt.disabled) return;
            const sel = this.$refs.native;
            sel.value = opt.value;
            this.selectedValue = opt.value;
            this.selectedLabel = opt.label;
            this.close();

            sel.dispatchEvent(new Event('input', { bubbles: true }));
            sel.dispatchEvent(new Event('change', { bubbles: true }));
        },

        moveHighlight(delta) {
            const list = this.filteredOptions;
            if (list.length === 0) return;
            this.highlightedIndex = (this.highlightedIndex + delta + list.length) % list.length;
        },

        selectHighlighted() {
            const list = this.filteredOptions;
            if (list[this.highlightedIndex]) {
                this.selectOption(list[this.highlightedIndex]);
            }
        },
    };
};

window.initGrafikPemasukan = function (canvasId, labels, data, tipe = 'bar', dataPengeluaran = []) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    if (canvas._chartInstance) {
        canvas._chartInstance.destroy();
    }

    const formatRupiah = (nilai) => {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(nilai));
    };

    const isLine = tipe === 'line';
    const datasets = [
        {
            label: 'Pemasukan',
            data: data,
            backgroundColor: isLine ? 'rgba(29, 78, 216, 0.12)' : '#1D4ED8',
            borderColor: '#1D4ED8',
            borderWidth: isLine ? 2.5 : 0,
            tension: 0.35,
            fill: isLine,
            pointBackgroundColor: '#1D4ED8',
            pointRadius: isLine ? 4 : 0,
            hoverBackgroundColor: '#1E40AF',
            borderRadius: 6,
            maxBarThickness: 28,
        },
    ];

    if (Array.isArray(dataPengeluaran) && dataPengeluaran.length > 0) {
        datasets.push({
            label: 'Pengeluaran',
            data: dataPengeluaran,
            backgroundColor: isLine ? 'rgba(225, 29, 72, 0.10)' : '#E11D48',
            borderColor: '#E11D48',
            borderWidth: isLine ? 2.5 : 0,
            tension: 0.35,
            fill: isLine,
            pointBackgroundColor: '#E11D48',
            pointRadius: isLine ? 4 : 0,
            hoverBackgroundColor: '#BE123C',
            borderRadius: 6,
            maxBarThickness: 28,
        });
    }

    canvas._chartInstance = new Chart(canvas.getContext('2d'), {
        type: isLine ? 'line' : 'bar',
        data: {
            labels: labels,
            datasets: datasets,
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: datasets.length > 1,
                    position: 'top',
                    align: 'end',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        color: '#475569',
                        font: {
                            family: 'Plus Jakarta Sans, sans-serif',
                            size: 12,
                        },
                    },
                },
                tooltip: {
                    backgroundColor: '#0F172A',
                    titleColor: '#F8FAFC',
                    bodyColor: '#F8FAFC',
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y ?? 0)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                    },
                    ticks: {
                        color: '#475569',
                        font: {
                            family: 'Plus Jakarta Sans, sans-serif',
                            size: 12,
                        },
                    },
                },
                y: {
                    beginAtZero: true,
                    border: {
                        display: false,
                    },
                    grid: {
                        color: '#E2E8F0',
                    },
                    ticks: {
                        color: '#475569',
                        font: {
                            family: 'Plus Jakarta Sans, sans-serif',
                            size: 12,
                        },
                        callback: (value) => {
                            if (value >= 1_000_000) {
                                return 'Rp ' + (value / 1_000_000).toLocaleString('id-ID') + ' jt';
                            }
                            if (value >= 1_000) {
                                return 'Rp ' + (value / 1_000).toLocaleString('id-ID') + ' rb';
                            }
                            return 'Rp ' + value;
                        },
                    },
                },
            },
        },
    });
};

window.initGrafikPertumbuhanAdmin = function (canvasId, labels, dataPengguna, dataInvoice) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    if (canvas._chartInstance) {
        canvas._chartInstance.destroy();
    }

    canvas._chartInstance = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Pengguna Baru',
                    data: dataPengguna,
                    backgroundColor: '#93C5FD',
                    borderRadius: 6,
                    maxBarThickness: 24,
                },
                {
                    label: 'Invoice Terbit',
                    data: dataInvoice,
                    backgroundColor: '#1D4ED8',
                    borderRadius: 6,
                    maxBarThickness: 24,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        color: '#0F172A',
                        font: { family: 'Plus Jakarta Sans, sans-serif', size: 12 },
                    },
                },
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#475569', font: { size: 12 } } },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: '#E2E8F0' },
                    ticks: { precision: 0, color: '#475569', font: { size: 12 } },
                },
            },
        },
    });
};

window.formatRupiah = function (nilai) {
    const angka = Math.round(Number(nilai) || 0);
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);
};

window.formatTanggalId = function (tanggalStr) {
    if (!tanggalStr) return '-';
    const d = new Date(tanggalStr + 'T00:00:00');
    if (isNaN(d.getTime())) return tanggalStr;
    return d.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};

window.salinTeks = function (teks) {
    const nilai = String(teks ?? '');
    if (!nilai) return false;

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(nilai).catch(() => {});
        return true;
    }

    const area = document.createElement('textarea');
    area.value = nilai;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    area.style.left = '-9999px';
    document.body.appendChild(area);
    area.select();
    let berhasil = false;
    try {
        berhasil = document.execCommand('copy');
    } catch {
        berhasil = false;
    }
    document.body.removeChild(area);
    return berhasil;
};

window.canvasTtd = function (wireModel) {
    return {
        menggambar: false,
        adaGoresan: false,
        ctx: null,
        init() {
            const canvas = this.$refs.canvas;
            if (!canvas) return;
            this.ctx = canvas.getContext('2d');
            this.ctx.strokeStyle = '#0F172A';
            this.ctx.lineWidth = 2.2;
            this.ctx.lineCap = 'round';
            this.ctx.lineJoin = 'round';
        },
        posisi(e) {
            const canvas = this.$refs.canvas;
            const rect = canvas.getBoundingClientRect();
            const scaleX = canvas.width / rect.width;
            const scaleY = canvas.height / rect.height;
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return {
                x: (clientX - rect.left) * scaleX,
                y: (clientY - rect.top) * scaleY,
            };
        },
        mulai(e) {
            this.menggambar = true;
            const pos = this.posisi(e);
            this.ctx.beginPath();
            this.ctx.moveTo(pos.x, pos.y);
        },
        gerak(e) {
            if (!this.menggambar) return;
            const pos = this.posisi(e);
            this.ctx.lineTo(pos.x, pos.y);
            this.ctx.stroke();
            this.adaGoresan = true;
        },
        selesai() {
            if (!this.menggambar) return;
            this.menggambar = false;
            if (this.adaGoresan) {
                this.$wire.set(wireModel, this.$refs.canvas.toDataURL('image/png'));
            }
        },
        hapus() {
            const canvas = this.$refs.canvas;
            this.ctx.clearRect(0, 0, canvas.width, canvas.height);
            this.adaGoresan = false;
            this.$wire.set(wireModel, null);
        },
    };
};
