@extends('admin.layouts.app')

@section('title', 'Dashboard - Trolia Admin')

@section('content')
<style>
    /* Chart Filter Dropdown Styling */
    #chartDropdownMenu > div {
        transition: background-color 0.2s ease, padding-left 0.2s ease;
    }

    #chartDropdownMenu > div:hover {
        background-color: #f0f8f5;
        color: #2DB523;
        padding-left: 20px;
    }

    #chartDropdownMenu > div:first-child:hover {
        border-bottom-color: #e0e0e0;
    }

    /* Stat Card Nominal Styling (Selalu 1 Baris & Responsif) */
    .stat-nominal {
        font-size: clamp(16px, 1.3vw, 22px) !important;
        font-weight: 700 !important;
        color: #1a1a2e !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        display: block !important;
        line-height: 1.25 !important;
    }
    .stat-nominal .currency {
        font-size: 0.82em;
        font-weight: 600;
        color: #64748B;
        margin-right: 2px;
    }

    /* Stat Card Icon Styling */
    .stat-card-icon {
        width: 44px !important;
        height: 44px !important;
        border-radius: 10px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
        font-size: 20px !important;
        background: #E8F5E9 !important;
        color: #2DB523 !important;
    }


</style>

@php
    $hour = (int) now()->setTimezone('Asia/Jakarta')->format('H');
    if ($hour >= 4 && $hour < 11) {
        $greeting = 'Selamat Pagi';
    } elseif ($hour >= 11 && $hour < 15) {
        $greeting = 'Selamat Siang';
    } elseif ($hour >= 15 && $hour < 18) {
        $greeting = 'Selamat Sore';
    } else {
        $greeting = 'Selamat Malam';
    }

    $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $now = now()->setTimezone('Asia/Jakarta');
    $dayName = $days[$now->dayOfWeek];
    $monthName = $months[$now->month - 1];
    $dateStr = $dayName . ', ' . $now->format('d') . ' ' . $monthName . ' ' . $now->format('Y');
    
    // HAPUS DUMMY DATA - Semuanya sudah dari controller!
    // chartLabels, chartData, topProducts, increasePercentages
    // semuanya datang dari DashboardController
@endphp

<!-- Header -->
<div class="d-flex align-items-center justify-content-between mb-5">
    <div>
        <h4 class="mb-1 fw-bold" style="color:#1a1a2e;">{{ $greeting }}, {{ auth()->user()->name }}!</h4>
        <p class="mb-0" style="font-size:14px;color:#666;">Berikut ringkasan bisnis Trolia.</p>
    </div>
    <div style="font-size:14px;color:#999;background:#f8f9fa;padding:8px 16px;border-radius:8px;"> {{ $dateStr }}</div>
</div>

<!-- Statistics Cards (Selalu 1 Baris & Rapi) -->
<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Pelanggan Terdaftar</p>
                        <div class="stat-nominal" id="js-total-users">{{ $totalUsers ?? 2456 }}</div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Kurir Terdaftar</p>
                        <div class="stat-nominal" id="js-total-kurir">{{ $totalKurir ?? 24 }}</div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-truck"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Mitra Terdaftar</p>
                        <div class="stat-nominal" id="js-total-mitra">{{ $totalMitra ?? 17 }}</div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-shop"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Produk Aktif</p>
                        <div class="stat-nominal" id="js-total-barang">{{ $totalBarang ?? 1245 }}</div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-box-seam-fill"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Pendapatan Hari Ini</p>
                        <div class="stat-nominal" id="js-pendapatan-hari-ini" title="Rp {{ number_format($pendapatanHariIni ?? 2450000, 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format($pendapatanHariIni ?? 2450000, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-calendar-check"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Pesanan Hari Ini</p>
                        <div class="stat-nominal" id="js-pesanan-hari-ini">{{ $pesananHariIni ?? 0 }}</div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-bag-check"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Pendapatan</p>
                        <div class="stat-nominal" id="js-total-pendapatan" title="Rp {{ number_format($totalPendapatan ?? 8560000, 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format($totalPendapatan ?? 8560000, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-credit-card-fill"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Pengeluaran</p>
                        <div class="stat-nominal" id="js-total-pengeluaran" title="Rp {{ number_format($totalPengeluaran ?? 0, 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format($totalPengeluaran ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-wallet2"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Laba Bersih</p>
                        <div class="stat-nominal" id="js-laba-bersih" title="Rp {{ number_format($labaBersih ?? 0, 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format($labaBersih ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-graph-up-arrow"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Pendapatan COD</p>
                        <div class="stat-nominal" id="js-total-pendapatan-cod" title="Rp {{ number_format($totalPendapatanCod ?? 0, 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format($totalPendapatanCod ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-wallet2"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Pendapatan Cash (Tunai Langsung)</p>
                        <div class="stat-nominal" id="js-total-pendapatan-cash" title="Rp {{ number_format($totalCash ?? 0, 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format($totalCash ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-cash-stack"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Pendapatan Transfer Manual</p>
                        <div class="stat-nominal" id="js-total-pendapatan-transfer" title="Rp {{ number_format($totalPendapatanTransfer ?? 0, 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format($totalPendapatanTransfer ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon"><i class="bi bi-bank"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Chart & Top Products -->
<div class="row mb-4">
    <!-- Sales Chart -->
    <div class="col-lg-8 mb-4">
        <div class="card card-modern h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h5 class="mb-1 fw-bold" style="color:#1a1a2e;">Grafik Penjualan</h5>
                    </div>
                    <div class="position-relative" id="chartFilterWrapper">
                        <button 
                            onclick="toggleChartDropdown(event)" 
                            class="btn btn-sm d-flex align-items-center gap-2"
                            style="border:1px solid #dee2e6;border-radius:8px;background:#fff;font-size:13px;color:#1a1a2e;padding:6px 12px;">
                            <span id="chartFilterLabel">6 Bulan Terakhir</span>
                            <i class="bi bi-chevron-down" style="font-size:11px;"></i>
                        </button>
                        <div id="chartDropdownMenu" 
                             style="display:none;position:absolute;top:calc(100% + 6px);right:0;background:#fff;border:1px solid #dee2e6;border-radius:8px;box-shadow:0 4px 16px rgba(0,0,0,0.1);z-index:9999;min-width:160px;overflow:hidden;">
                            <div onclick="selectChartFilter('6 Bulan Terakhir')" style="padding:10px 16px;font-size:13px;cursor:pointer;color:#1a1a2e;border-bottom:1px solid #f1f1f1;">6 Bulan Terakhir</div>
                            <div onclick="selectChartFilter('7 Hari Terakhir')" style="padding:10px 16px;font-size:13px;cursor:pointer;color:#1a1a2e;border-bottom:1px solid #f1f1f1;">7 Hari Terakhir</div>
                            <div onclick="selectChartFilter('Bulan Ini')" style="padding:10px 16px;font-size:13px;cursor:pointer;color:#1a1a2e;">Bulan Ini</div>
                        </div>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Products -->
    <div class="col-lg-4 mb-4">
        <div class="card card-modern h-100">
            <div class="card-body">
                <h5 class="mb-1 fw-bold" style="color:#1a1a2e;">Top Produk</h5>
                <p class="text-muted mb-3" style="font-size:13px;">Berikut Produk Terlaris di Trolia</p>
                <div id="js-top-products">
                    @php $rank = 1; @endphp
                    @foreach($topProducts as $product)
                    <div class="product-item">
                        <div class="product-rank">{{ $rank++ }}</div>
                        <div class="product-details flex-grow-1">
                            <div class="product-name">{{ $product['name'] }}</div>
                            <div class="progress" style="height:6px;border-radius:3px;background:#e9ecef;">
                                <div class="progress-bar progress-bar-gradient" role="progressbar" 
                                     style="width: {{ $product['percentage'] }}%;" 
                                     aria-valuenow="{{ $product['sold'] }}" aria-valuemin="0" aria-valuemax="{{ $product['stok'] }}"></div>
                            </div>
                            <div class="product-sold">{{ $product['sold'] }} / {{ $product['stok'] }} terjual</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Script -->
<script>
    let salesChartInstance = null;
    
    // Map filter labels to API range parameters
    const filterRangeMap = {
        '6 Bulan Terakhir': '6months',
        '7 Hari Terakhir': '7days',
        'Bulan Ini': 'month'
    };

    /**
     * Format currency with auto-scaling
     * < 1.000: Rp 500
     * >= 1.000 dan < 1.000.000: Rp 10rb or Rp 10.5rb
     * >= 1.000.000: Rp 1.5jt
     */
    function formatCurrency(value) {
        if (value < 1000) {
            return 'Rp ' + Math.round(value);
        } else if (value < 1000000) {
            const rb = value / 1000;
            return 'Rp ' + (rb % 1 === 0 ? Math.round(rb) : rb.toFixed(1)) + 'rb';
        } else {
            const jt = value / 1000000;
            return 'Rp ' + (jt % 1 === 0 ? Math.round(jt) : jt.toFixed(1)) + 'jt';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('salesChart').getContext('2d');
        
        // Initial data from blade
        const chartLabels = {!! json_encode($chartLabels) !!};
        const chartData = {!! json_encode($chartData) !!};
        
        salesChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Penjualan (Rp)',
                    data: chartData,
                    borderColor: '#2DB523',
                    backgroundColor: 'rgba(45, 181, 35, 0.05)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 5,
                    pointBackgroundColor: '#2DB523',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 7,
                    pointHoverBackgroundColor: '#1fa316',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: 'rgba(26, 26, 46, 0.9)',
                        padding: 12,
                        titleFont: { size: 14, weight: 'bold' },
                        bodyFont: { size: 13 },
                        borderColor: '#2DB523',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                const value = context.parsed.y;
                                return formatCurrency(value);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false,
                        },
                        ticks: {
                            callback: function(value) {
                                return formatCurrency(value);
                            },
                            font: { size: 12 },
                            color: '#999'
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false,
                        },
                        ticks: {
                            font: { size: 12 },
                            color: '#999'
                        }
                    }
                }
            }
        });
    });

    // Custom Dropdown Functions
    function toggleChartDropdown(event) {
        event.stopPropagation();
        const menu = document.getElementById('chartDropdownMenu');
        menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
    }

    function selectChartFilter(label) {
        document.getElementById('chartFilterLabel').textContent = label;
        document.getElementById('chartDropdownMenu').style.display = 'none';
        
        // Get the range parameter from the label
        const range = filterRangeMap[label] || '30days';
        
        // Fetch new chart data from the API
        fetch(`/admin/dashboard/sales-chart?range=${range}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                // Update the chart with new data
                if (salesChartInstance) {
                    salesChartInstance.data.labels = data.labels;
                    salesChartInstance.data.datasets[0].data = data.data;
                    salesChartInstance.update();
                }
            })
            .catch(error => {
                console.error('Error fetching sales chart data:', error);
            });
    }

    document.addEventListener('click', function(e) {
        const wrapper = document.getElementById('chartFilterWrapper');
        const menu = document.getElementById('chartDropdownMenu');
        if (menu && wrapper && !wrapper.contains(e.target)) {
            menu.style.display = 'none';
        }
    });
</script>

<script>
(function() {
    function formatRupiah(value) {
        return '<span class="currency">Rp</span>' + Math.round(value).toLocaleString('id-ID');
    }

    function renderTopProducts(products) {
        const container = document.getElementById('js-top-products');
        if (!container) return;
        let html = '';
        products.forEach(function(product, index) {
            html += `
                <div class="product-item">
                    <div class="product-rank">${index + 1}</div>
                    <div class="product-details flex-grow-1">
                        <div class="product-name">${product.name}</div>
                        <div class="progress" style="height:6px;border-radius:3px;background:#e9ecef;">
                            <div class="progress-bar progress-bar-gradient" role="progressbar" style="width: ${product.percentage}%;"></div>
                        </div>
                        <div class="product-sold">${product.sold} / ${product.stok} terjual</div>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
    }

    async function refreshDashboard() {
        try {
            const response = await fetch('{{ route("admin.dashboard.data") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();

            const elUsers = document.getElementById('js-total-users');
            if (elUsers) elUsers.textContent = data.totalUsers;

            const elKurir = document.getElementById('js-total-kurir');
            if (elKurir) elKurir.textContent = data.totalKurir;

            const elMitra = document.getElementById('js-total-mitra');
            if (elMitra) elMitra.textContent = data.totalMitra;

            const elPendapatan = document.getElementById('js-total-pendapatan');
            if (elPendapatan) {
                elPendapatan.innerHTML = formatRupiah(data.totalPendapatan);
                elPendapatan.title = 'Rp ' + Math.round(data.totalPendapatan).toLocaleString('id-ID');
            }

            const elPendapatanCod = document.getElementById('js-total-pendapatan-cod');
            if (elPendapatanCod) {
                elPendapatanCod.innerHTML = formatRupiah(data.totalPendapatanCod || 0);
                elPendapatanCod.title = 'Rp ' + Math.round(data.totalPendapatanCod || 0).toLocaleString('id-ID');
            }

            const elPendapatanCash = document.getElementById('js-total-pendapatan-cash');
            if (elPendapatanCash) {
                elPendapatanCash.innerHTML = formatRupiah(data.totalCash || 0);
                elPendapatanCash.title = 'Rp ' + Math.round(data.totalCash || 0).toLocaleString('id-ID');
            }

            const elPendapatanTransfer = document.getElementById('js-total-pendapatan-transfer');
            if (elPendapatanTransfer) {
                elPendapatanTransfer.innerHTML = formatRupiah(data.totalPendapatanTransfer || 0);
                elPendapatanTransfer.title = 'Rp ' + Math.round(data.totalPendapatanTransfer || 0).toLocaleString('id-ID');
            }

            const elBarang = document.getElementById('js-total-barang');
            if (elBarang) elBarang.textContent = data.totalBarang;

            const elPendapatanHariIni = document.getElementById('js-pendapatan-hari-ini');
            if (elPendapatanHariIni) {
                elPendapatanHariIni.innerHTML = formatRupiah(data.pendapatanHariIni);
                elPendapatanHariIni.title = 'Rp ' + Math.round(data.pendapatanHariIni).toLocaleString('id-ID');
            }

            const elPesananHariIni = document.getElementById('js-pesanan-hari-ini');
            if (elPesananHariIni) elPesananHariIni.textContent = data.pesananHariIni;

            renderTopProducts(data.topProducts);
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshDashboard, 10000);
})();
</script>
@endsection