<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Expense;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private function getPendapatanQuery(array|string|null $metode = null, bool $includePickup = false)
    {
        $query = Pembayaran::where('status', 'sudah_bayar')
            ->whereHas('pesanan', function ($q) {
                $q->where('status', '!=', 'dibatalkan');
            });

        if ($metode !== null) {
            $methods = is_array($metode) ? $metode : [$metode];

            $query->where(function ($paymentQuery) use ($methods, $includePickup) {
                $paymentQuery->whereIn('metode', $methods);

                if ($includePickup) {
                    $paymentQuery->orWhereHas('pesanan', function ($q) {
                        $q->where('metode_pengiriman', 'pickup');
                    });
                }
            });

            if (! $includePickup) {
                $query->whereHas('pesanan', function ($q) {
                    $q->where('metode_pengiriman', '!=', 'pickup');
                });
            }
        }

        return $query;
    }

    public function index()
    {
        // Get current week and previous week dates with Jakarta timezone
        $now = now()->setTimezone('Asia/Jakarta');
        $thisWeekStart = $now->copy()->startOfWeek()->toDateString();
        $lastWeekStart = $now->copy()->subWeek()->startOfWeek()->toDateString();
        $lastWeekEnd = $now->copy()->subWeek()->endOfWeek()->toDateString();

        // Get today and yesterday dates
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();

        // ===== CURRENT DATA (This Week) =====
        $totalUsers = User::role('pelanggan', 'api')->count();
        $totalBarang = Barang::where('is_aktif', true)->count();
        $totalPesanan = Pesanan::whereNotIn('status', ['dibatalkan'])->count();
        $totalPendapatan = $this->getPendapatanQuery()->sum('jumlah');
        $totalPendapatanCod = $this->getPendapatanQuery(
            ['cod', 'COD', 'bayar_ditempat', 'bayar di tempat'],
            true
        )->sum('jumlah');
        $totalCash = $this->getPendapatanQuery(['cash', 'tunai', 'direct'])->sum('jumlah');
        $totalPendapatanTransfer = $this->getPendapatanQuery(['transfer', 'bank_transfer', 'manual'])->sum('jumlah');
        $totalPengeluaran = Expense::sum('total_pengeluaran');
        $labaBersih = $totalPendapatan - $totalPengeluaran;
        $totalKurir = User::role('kurir', 'api')->count();
        $totalMitra = User::role('mitra', 'api')->count();
        $pesananPending = Pesanan::where('status', 'pending')->count();

        // ===== DATA MINGGU LALU (For Percentage Calculation) =====
        $usersLastWeek = User::role('pelanggan', 'api')
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->count();
        
        $barangLastWeek = Barang::where('is_aktif', true)
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->count();
        
        $pesananLastWeek = Pesanan::whereNotIn('status', ['dibatalkan'])
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->count();
        
        $pendapatanLastWeek = Pembayaran::where('status', 'sudah_bayar')
            ->whereHas('pesanan', function ($q) {
                $q->where('status', '!=', 'dibatalkan');
            })
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->sum('jumlah');
        
        $pesananPendingLastWeek = Pesanan::where('status', 'pending')
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->count();
        
        $kurirLastWeek = User::role('kurir', 'api')
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->count();
        
        $mitraLastWeek = User::role('mitra', 'api')
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->count();

        // ===== PENDAPATAN HARI INI vs KEMARIN =====
        $pendapatanHariIni = Pembayaran::whereDate('created_at', $today)
            ->where('status', 'sudah_bayar')
            ->whereHas('pesanan', function ($q) {
                $q->where('status', '!=', 'dibatalkan');
            })
            ->sum('jumlah');

        $pesananHariIni = Pesanan::whereDate('created_at', $today)
            ->where('status', '!=', 'dibatalkan')
            ->count();

        $pendapatanKemarin = Pembayaran::whereDate('created_at', $yesterday)
            ->where('status', 'sudah_bayar')
            ->whereHas('pesanan', function ($q) {
                $q->where('status', '!=', 'dibatalkan');
            })
            ->sum('jumlah');

        // ===== GRAFIK PENJUALAN (Last 6 Months) =====
        $now = now()->setTimezone('Asia/Jakarta');
        $last6MonthsStart = $now->copy()->subMonths(5)->startOfMonth();
        
        // Get sales data for last 6 months grouped by month
        $salesData = Pembayaran::where('status', 'sudah_bayar')
            ->whereHas('pesanan', function ($q) {
                $q->where('status', '!=', 'dibatalkan');
            })
            ->where('created_at', '>=', $last6MonthsStart)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as bulan, SUM(jumlah) as total")
            ->groupBy('bulan')
            ->orderBy('bulan', 'asc')
            ->get();

        // Format chart data with Indonesian month abbreviations
        $chartLabels = [];
        $chartData = [];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        
        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $monthStr = $date->format('Y-m');
            $monthLabel = $monthNames[$date->month - 1];
            
            $sale = $salesData->firstWhere('bulan', $monthStr);
            $chartLabels[] = $monthLabel;
            $chartData[] = $sale ? (int)$sale->total : 0;
        }

        // ===== TOP 5 PRODUK (Most Sold) =====
        $topProducts = Barang::select('barangs.id', 'barangs.nama', 'barangs.satuan')
            ->selectRaw('COALESCE(SUM(CASE WHEN pesanans.status != "dibatalkan" THEN detail_pesanans.jumlah ELSE 0 END), 0) as jumlah_terjual')
            ->selectRaw('COALESCE(stok_barangs.jumlah, 0) as stok')
            ->leftJoin('detail_pesanans', 'barangs.id', '=', 'detail_pesanans.barang_id')
            ->leftJoin('pesanans', 'detail_pesanans.pesanan_id', '=', 'pesanans.id')
            ->leftJoin('stok_barangs', 'barangs.id', '=', 'stok_barangs.barang_id')
            ->groupBy('barangs.id', 'barangs.nama', 'barangs.satuan', 'stok_barangs.jumlah')
            ->orderByDesc('jumlah_terjual')
            ->limit(5)
            ->get();

        // Format top products with real stock data
        $topProductsFormatted = $topProducts->map(function($product) {
            $stokSekarang = (int)$product->stok;
            $jumlah_terjual = (int)$product->jumlah_terjual;
            $stokAwal = $stokSekarang + $jumlah_terjual;
            $stok = max(1, $stokAwal);
            $percentageWidth = min(100, ($jumlah_terjual / $stok) * 100);
            return [
                'name' => $product->nama,
                'sold' => $jumlah_terjual,
                'stok' => $stokAwal,
                'percentage' => $percentageWidth,
                'satuan' => $product->satuan,
            ];
        });

        // ===== CALCULATE PERCENTAGE INCREASE WITH STATUS =====
        $increasePercentages = [
            'users' => $this->calculatePercentageWithStatus($totalUsers, $usersLastWeek),
            'barang' => $this->calculatePercentageWithStatus($totalBarang, $barangLastWeek),
            'pesanan' => $this->calculatePercentageWithStatus($totalPesanan, $pesananLastWeek),
            'pendapatan' => $this->calculatePercentageWithStatus($totalPendapatan, $pendapatanLastWeek),
            'pending' => $this->calculatePercentageWithStatus($pesananPending, $pesananPendingLastWeek),
            'kurir' => $this->calculatePercentageWithStatus($totalKurir, $kurirLastWeek),
            'mitra' => $this->calculatePercentageWithStatus($totalMitra, $mitraLastWeek),
            'pendapatanHariIni' => $this->calculatePercentageWithStatus($pendapatanHariIni, $pendapatanKemarin),
        ];

        return view('admin.dashboard', [
            'totalUsers' => $totalUsers,
            'totalBarang' => $totalBarang,
            'totalPesanan' => $totalPesanan,
            'totalPendapatan' => $totalPendapatan,
            'totalPendapatanCod' => $totalPendapatanCod,
            'totalCash' => $totalCash,
            'totalPendapatanTransfer' => $totalPendapatanTransfer,
            'totalPengeluaran' => $totalPengeluaran,
            'labaBersih' => $labaBersih,
            'totalKurir' => $totalKurir,
            'totalMitra' => $totalMitra,
            'pesananPending' => $pesananPending,
            'pendapatanHariIni' => $pendapatanHariIni,
            'pesananHariIni' => $pesananHariIni,
            'increasePercentages' => $increasePercentages,
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'topProducts' => $topProductsFormatted,
        ]);
    }

    public function data()
    {
        $now = now()->setTimezone('Asia/Jakarta');
        $thisWeekStart = $now->copy()->startOfWeek()->toDateString();
        $lastWeekStart = $now->copy()->subWeek()->startOfWeek()->toDateString();
        $lastWeekEnd = $now->copy()->subWeek()->endOfWeek()->toDateString();
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();

        $totalUsers = User::role('pelanggan', 'api')->count();
        $totalBarang = Barang::where('is_aktif', true)->count();
        $totalPendapatan = $this->getPendapatanQuery()->sum('jumlah');
        $totalPendapatanCod = $this->getPendapatanQuery(
            ['cod', 'COD', 'bayar_ditempat', 'bayar di tempat'],
            true
        )->sum('jumlah');
        $totalCash = $this->getPendapatanQuery(['cash', 'tunai', 'direct'])->sum('jumlah');
        $totalPendapatanTransfer = $this->getPendapatanQuery(['transfer', 'bank_transfer', 'manual'])->sum('jumlah');
        $totalPengeluaran = Expense::sum('total_pengeluaran');
        $labaBersih = $totalPendapatan - $totalPengeluaran;
        $totalKurir = User::role('kurir', 'api')->count();
        $totalMitra = User::role('mitra', 'api')->count();

        $pendapatanHariIni = Pembayaran::whereDate('created_at', $today)
            ->where('status', 'sudah_bayar')
            ->whereHas('pesanan', function ($q) {
                $q->where('status', '!=', 'dibatalkan');
            })
            ->sum('jumlah');

        $pesananHariIni = Pesanan::whereDate('created_at', $today)
            ->where('status', '!=', 'dibatalkan')
            ->count();

        $topProducts = Barang::select('barangs.id', 'barangs.nama', 'barangs.satuan')
            ->selectRaw('COALESCE(SUM(CASE WHEN pesanans.status != "dibatalkan" THEN detail_pesanans.jumlah ELSE 0 END), 0) as jumlah_terjual')
            ->selectRaw('COALESCE(stok_barangs.jumlah, 0) as stok')
            ->leftJoin('detail_pesanans', 'barangs.id', '=', 'detail_pesanans.barang_id')
            ->leftJoin('pesanans', 'detail_pesanans.pesanan_id', '=', 'pesanans.id')
            ->leftJoin('stok_barangs', 'barangs.id', '=', 'stok_barangs.barang_id')
            ->groupBy('barangs.id', 'barangs.nama', 'barangs.satuan', 'stok_barangs.jumlah')
            ->orderByDesc('jumlah_terjual')
            ->limit(5)
            ->get();

        $topProductsFormatted = $topProducts->map(function($product) {
            $stokSekarang = (int)$product->stok;
            $jumlah_terjual = (int)$product->jumlah_terjual;
            $stokAwal = $stokSekarang + $jumlah_terjual;
            $stok = max(1, $stokAwal);
            $percentageWidth = min(100, ($jumlah_terjual / $stok) * 100);
            return [
                'name' => $product->nama,
                'sold' => $jumlah_terjual,
                'stok' => $stokAwal,
                'percentage' => $percentageWidth,
                'satuan' => $product->satuan,
            ];
        });

        return response()->json([
            'totalUsers' => $totalUsers,
            'totalBarang' => $totalBarang,
            'totalPendapatan' => $totalPendapatan,
            'totalPendapatanCod' => $totalPendapatanCod,
            'totalCash' => $totalCash,
            'totalPendapatanTransfer' => $totalPendapatanTransfer,
            'totalPengeluaran' => $totalPengeluaran,
            'labaBersih' => $labaBersih,
            'totalKurir' => $totalKurir,
            'totalMitra' => $totalMitra,
            'pendapatanHariIni' => $pendapatanHariIni,
            'pesananHariIni' => $pesananHariIni,
            'topProducts' => $topProductsFormatted,
        ]);
    }

    /**
     * Get sales chart data for a specific date range
     * @param Request $request - contains 'range' parameter: 7days, month, or 6months
     */
    public function getSalesChartData(Request $request)
    {
        $range = $request->input('range', '6months');
        $now = now()->setTimezone('Asia/Jakarta');
        
        $startDate = match($range) {
            '7days' => $now->copy()->subDays(6)->startOfDay(),
            'month' => $now->copy()->startOfMonth(),
            '6months' => $now->copy()->subMonths(5)->startOfMonth(),
            default => $now->copy()->subMonths(5)->startOfMonth(),
        };
        
        $endDate = $now->copy()->endOfDay();
        
        if ($range === '6months') {
            // For 6 months view, aggregate data per month
            $salesData = Pembayaran::where('status', 'sudah_bayar')
                ->whereHas('pesanan', function ($q) {
                    $q->where('status', '!=', 'dibatalkan');
                })
                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as bulan, SUM(jumlah) as total")
                ->groupBy('bulan')
                ->orderBy('bulan', 'asc')
                ->get();
            
            // Generate 6 months of labels
            $chartLabels = [];
            $chartData = [];
            $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            
            for ($i = 5; $i >= 0; $i--) {
                $date = $now->copy()->subMonths($i);
                $monthStr = $date->format('Y-m');
                $monthLabel = $monthNames[$date->month - 1];
                
                $sale = $salesData->firstWhere('bulan', $monthStr);
                $chartLabels[] = $monthLabel;
                $chartData[] = $sale ? (int)$sale->total : 0;
            }
        } else {
            // Get sales data grouped by date
            $salesData = Pembayaran::where('status', 'sudah_bayar')
                ->whereHas('pesanan', function ($q) {
                    $q->where('status', '!=', 'dibatalkan');
                })
                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('DATE(created_at) as tanggal, SUM(jumlah) as total')
                ->groupBy('tanggal')
                ->orderBy('tanggal', 'asc')
                ->get();
            
            // Format chart data based on range
            $chartLabels = [];
            $chartData = [];
            $numberOfDays = match($range) {
                '7days' => 7,
                'month' => $now->daysInMonth,
                default => 7,
            };
            
            if ($range === 'month') {
                // For month view, show dates 1-end of month
                $startDate = $now->copy()->startOfMonth();
                $daysCount = $startDate->daysInMonth;
                
                for ($i = 1; $i <= $daysCount; $i++) {
                    $date = $startDate->copy()->setDay($i);
                    $dateStr = $date->toDateString();
                    $dateLabel = $date->format('d');
                    
                    $sale = $salesData->firstWhere('tanggal', $dateStr);
                    $chartLabels[] = $dateLabel;
                    $chartData[] = $sale ? (int)$sale->total : 0;
                }
            } else {
                // For 7 days view
                for ($i = $numberOfDays - 1; $i >= 0; $i--) {
                    $date = $now->copy()->subDays($i);
                    $dateStr = $date->toDateString();
                    $dateLabel = $date->format('d M');
                    
                    $sale = $salesData->firstWhere('tanggal', $dateStr);
                    $chartLabels[] = $dateLabel;
                    $chartData[] = $sale ? (int)$sale->total : 0;
                }
            }
        }
        
        return response()->json([
            'labels' => $chartLabels,
            'data' => $chartData,
            'range' => $range,
        ]);
    }

    /**
     * Calculate percentage increase with status
     * @param int|float $currentValue - Current value (e.g., total users this week)
     * @param int|float $previousValue - Previous value (e.g., total users last week)
     * @return array - Array with 'value' and 'status' keys
     */
    private function calculatePercentageWithStatus($currentValue, $previousValue)
    {
        // Both values are zero - no change
        if ($currentValue == 0 && $previousValue == 0) {
            return [
                'value' => null,
                'status' => 'no_change'
            ];
        }

        // Previous value is zero but current value has data - NEW data
        if ($previousValue == 0 && $currentValue > 0) {
            return [
                'value' => $currentValue,
                'status' => 'new'
            ];
        }

        // Previous value exists - calculate percentage
        if ($previousValue > 0) {
            $percentage = round((($currentValue - $previousValue) / $previousValue) * 100);
            
            if ($percentage > 0) {
                return [
                    'value' => $percentage,
                    'status' => 'increase'
                ];
            } elseif ($percentage < 0) {
                return [
                    'value' => $percentage,
                    'status' => 'decrease'
                ];
            } else {
                return [
                    'value' => null,
                    'status' => 'no_change'
                ];
            }
        }

        // Default case: no data
        return [
            'value' => null,
            'status' => 'no_change'
        ];
    }
}