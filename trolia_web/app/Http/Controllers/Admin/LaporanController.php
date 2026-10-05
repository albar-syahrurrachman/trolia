<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Expense;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Toko;
use App\Services\PendapatanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LaporanController extends Controller
{
    protected ?string $kategoriLaporan = null;

    public function __construct(private PendapatanService $pendapatanService)
    {
    }

    protected function getDaftarTransaksi(string $bulanAktif, ?string $kategori = null)
    {
        $pesanans = Pesanan::with(['user', 'detailPesanan.barang.kategori'])
            ->where('status', '!=', 'dibatalkan')
            ->when($kategori, fn ($query) => $query->whereHas('detailPesanan.barang.kategori', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)))
            ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$bulanAktif])
            ->orderByDesc('created_at')
            ->get();

        $toko = Toko::where('is_aktif', true)->first();

        return $pesanans->map(function ($p) use ($toko, $kategori) {
            $isPickup = $p->metode_pengiriman === 'pickup';

            $nama = $p->user?->name ?? $p->nama_pembeli_manual ?? '-';
            $telepon = $p->user?->whatsapp !== null
                ? format_phone_local($p->user->whatsapp)
                : ($p->whatsapp_pembeli_manual ?? '-');
            $alamat = $isPickup
                ? ($toko->alamat ?? 'Ambil di Toko')
                : ($p->alamat_pengiriman ?: ($p->user?->alamat ?? '-'));

            $total = $kategori === null
                ? $p->total_harga
                : $p->detailPesanan
                    ->filter(fn ($detail) => $detail->barang?->kategori?->nama === $kategori)
                    ->sum('subtotal');

            return [
                'nomor_transaksi' => $p->nomor_transaksi,
                'tanggal' => $p->created_at->format('d M Y, H:i'),
                'nama' => $nama,
                'telepon' => $telepon,
                'alamat' => $alamat,
                'total' => $total,
            ];
        });
    }

    /**
     * Ambil semua data laporan (dipakai bersama oleh index, exportExcel, exportPdf)
     * supaya query-nya konsisten dan tidak duplikat.
     *
     * @param string|null $bulanTerpilih Format Y-m (misal "2026-07"). Default: bulan berjalan.
     */
    protected function getLaporanData(?string $bulanTerpilih = null, ?string $kategori = null)
    {
        $kategori ??= $this->kategoriLaporan;
        // Validasi & fallback ke bulan berjalan jika format tidak valid / kosong
        if ($bulanTerpilih && preg_match('/^\d{4}-\d{2}$/', $bulanTerpilih)) {
            $bulanAktif = $bulanTerpilih;
        } else {
            $bulanAktif = now()->format('Y-m');
        }

        // ==== DATA BULAN TERPILIH ====

        $awalBulan = Carbon::parse($bulanAktif . '-01')->startOfMonth()->toDateString();
        $akhirBulan = Carbon::parse($bulanAktif . '-01')->endOfMonth()->toDateString();

        $pendapatanBulanIni = $this->pendapatanService->getTotalPendapatan($awalBulan, $akhirBulan, null, $kategori);
        $totalCOD = $this->pendapatanService->getTotalPendapatan(null, null, [
            'cod',
            'COD',
            'bayar_ditempat',
            'bayar di tempat',
            'pickup',
        ], $kategori);
        $totalCash = $this->pendapatanService->getTotalPendapatan(null, null, ['cash', 'tunai', 'direct'], $kategori);
        $totalTransfer = $this->pendapatanService->getTotalPendapatan(null, null, ['transfer', 'bank_transfer', 'manual'], $kategori);
        $expenseQuery = Expense::query()->whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$bulanAktif]);
        $expenseQuery->when($kategori, fn ($query) => $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)));
        $totalPengeluaranBulanIni = $expenseQuery->sum('total_pengeluaran');
        $labaBersihBulanIni = $pendapatanBulanIni - $totalPengeluaranBulanIni;

        $totalPesananBulanIni = Pesanan::where('status', '!=', 'dibatalkan')
            ->when($kategori, fn ($query) => $query->whereHas('detailPesanan.barang.kategori', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)))
            ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$bulanAktif])
            ->count();

        $topBarangBulanIni = DetailPesanan::selectRaw('barang_id, SUM(jumlah) as total_terjual')
            ->whereHas('pesanan', function ($q) use ($bulanAktif) {
                $q->where('status', '!=', 'dibatalkan')
                  ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$bulanAktif]);
            })
            ->when($kategori, fn ($query) => $query->whereHas('barang.kategori', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)))
            ->groupBy('barang_id')
            ->orderByDesc('total_terjual')
            ->with('barang')
            ->first();

        $barangTerlarisBulanIni = $topBarangBulanIni?->barang?->nama ?? '-';

        // ==== DATA TOTAL KESELURUHAN (ALL-TIME) ====

        $totalPendapatanKeseluruhan = $this->pendapatanService->getTotalPendapatan(null, null, null, $kategori);
        $totalPengeluaranQuery = Expense::query();
        $totalPengeluaranQuery->when($kategori, fn ($query) => $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)));
        $totalPengeluaranKeseluruhan = $totalPengeluaranQuery->sum('total_pengeluaran');
        $totalLabaBersihAllTime = $totalPendapatanKeseluruhan - $totalPengeluaranKeseluruhan;
        $labaBersihKeseluruhan = $totalLabaBersihAllTime;

        $totalPesananKeseluruhan = Pesanan::where('status', '!=', 'dibatalkan')
            ->when($kategori, fn ($query) => $query->whereHas('detailPesanan.barang.kategori', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)))
            ->count();

        // Top 5 Barang Terlaris ALL-TIME (dipakai untuk KPI "Barang Terlaris" di section Total Keseluruhan)
        $topBarangKeseluruhan = DetailPesanan::selectRaw('barang_id, SUM(jumlah) as total_terjual')
            ->whereHas('pesanan', function ($q) {
                $q->where('status', '!=', 'dibatalkan');
            })
            ->when($kategori, fn ($query) => $query->whereHas('barang.kategori', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)))
            ->groupBy('barang_id')
            ->orderByDesc('total_terjual')
            ->limit(5)
            ->with('barang')
            ->get();

        $barangTerlarisKeseluruhan = $topBarangKeseluruhan->first()?->barang?->nama ?? '-';

        // Top 5 Barang Terlaris KHUSUS BULAN/TAHUN TERPILIH (dipakai untuk tabel, ikut filter)
        $topBarang = DetailPesanan::selectRaw('barang_id, SUM(jumlah) as total_terjual')
            ->whereHas('pesanan', function ($q) use ($bulanAktif) {
                $q->where('status', '!=', 'dibatalkan')
                  ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$bulanAktif]);
            })
            ->when($kategori, fn ($query) => $query->whereHas('barang.kategori', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)))
            ->groupBy('barang_id')
            ->orderByDesc('total_terjual')
            ->limit(5)
            ->with('barang')
            ->get();

        // Untuk progress bar di Top 5: nilai tertinggi jadi patokan 100%
        $maxTerjual = $topBarang->max('total_terjual') ?: 1;

        $daftarTransaksi = $this->getDaftarTransaksi($bulanAktif, $kategori);

        $pengeluaranPerKategori = Expense::selectRaw('expense_category_id, SUM(total_pengeluaran) as total')
            ->whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$bulanAktif])
            ->when($kategori, fn ($query) => $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)))
            ->with('category')
            ->groupBy('expense_category_id')
            ->orderByDesc('total')
            ->get();

        // ==== DAFTAR TAHUN UNTUK DROPDOWN FILTER ====
        // Rentang tahun bebas dipilih: dari tahun transaksi paling lama (atau 4 tahun
        // ke belakang jika belum ada data sama sekali) sampai tahun berjalan.
        $tahunAktif = (int) substr($bulanAktif, 0, 4);
        $tahunSekarang = (int) now()->format('Y');

        $tahunTransaksiPalingLama = Pembayaran::min('created_at');
        $tahunDariData = $tahunTransaksiPalingLama
            ? (int) Carbon::parse($tahunTransaksiPalingLama)->format('Y')
            : $tahunSekarang;

        // Selalu sediakan minimal 5 tahun ke belakang dari tahun sekarang, terlepas dari
        // seberapa baru data transaksinya, supaya admin tetap bisa menelusuri histori lama.
        $tahunAwal = min($tahunDariData, $tahunSekarang - 4, $tahunAktif);
        $tahunAkhir = max($tahunSekarang, $tahunAktif);

        $daftarTahun = collect(range($tahunAkhir, $tahunAwal))->values();

        $daftarBulan = collect([
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ]);

        return [
            'kategoriLaporan'            => $kategori,
            'bulanIni'                    => $bulanAktif,
            'tahunAktif'                  => $tahunAktif,
            'bulanAktifAngka'             => substr($bulanAktif, 5, 2),
            'daftarTahun'                 => $daftarTahun,
            'daftarBulan'                 => $daftarBulan,

            // Bulan terpilih
            'pendapatanBulanIni'          => $pendapatanBulanIni,
            'totalPengeluaranBulanIni'    => $totalPengeluaranBulanIni,
            'labaBersihBulanIni'          => $labaBersihBulanIni,
            'totalPesananBulanIni'        => $totalPesananBulanIni,
            'barangTerlarisBulanIni'      => $barangTerlarisBulanIni,

            // Total keseluruhan
            'totalPendapatanKeseluruhan'  => $totalPendapatanKeseluruhan,
            'totalCOD'                    => $totalCOD,
            'totalPendapatanCod'          => $totalCOD,
            'totalCash'                   => $totalCash,
            'totalTransfer'               => $totalTransfer,
            'totalPendapatanTransfer'    => $totalTransfer,
            'totalPengeluaranKeseluruhan' => $totalPengeluaranKeseluruhan,
            'totalLabaBersihAllTime'      => $totalLabaBersihAllTime,
            'labaBersihKeseluruhan'       => $labaBersihKeseluruhan,
            'totalPesananKeseluruhan'     => $totalPesananKeseluruhan,
            'barangTerlarisKeseluruhan'   => $barangTerlarisKeseluruhan,
            'pengeluaranPerKategori'      => $pengeluaranPerKategori,

            // Tabel
            'topBarang'                   => $topBarang,
            'maxTerjual'                  => $maxTerjual,
            'daftarTransaksi'             => $daftarTransaksi,
        ];
    }

    public function index(Request $request)
    {
        $bulanTerpilih = $request->query('bulan');

        return view('admin.laporan.index', $this->getLaporanData($bulanTerpilih));
    }

    public function data(Request $request)
    {
        $bulanTerpilih = $request->query('bulan');
        $data = $this->getLaporanData($bulanTerpilih);

        return response()->json([
            'pendapatanBulanIni' => $data['pendapatanBulanIni'],
            'totalPengeluaranBulanIni' => $data['totalPengeluaranBulanIni'],
            'labaBersihBulanIni' => $data['labaBersihBulanIni'],
            'totalPesananBulanIni' => $data['totalPesananBulanIni'],
            'barangTerlarisBulanIni' => $data['barangTerlarisBulanIni'],
            'totalPendapatanKeseluruhan' => $data['totalPendapatanKeseluruhan'],
            'totalCOD' => $data['totalCOD'],
            'totalCash' => $data['totalCash'],
            'totalTransfer' => $data['totalTransfer'],
            'totalPengeluaranKeseluruhan' => $data['totalPengeluaranKeseluruhan'],
            'totalLabaBersihAllTime' => $data['totalLabaBersihAllTime'],
            'labaBersihKeseluruhan' => $data['labaBersihKeseluruhan'],
            'totalPesananKeseluruhan' => $data['totalPesananKeseluruhan'],
            'barangTerlarisKeseluruhan' => $data['barangTerlarisKeseluruhan'],
            'pengeluaranPerKategori' => $data['pengeluaranPerKategori']->map(function ($item) {
                return [
                    'nama' => $item->category->nama ?? 'Lainnya',
                    'total' => (float) $item->total,
                ];
            }),
            'maxTerjual' => $data['maxTerjual'],
            'topBarang' => $data['topBarang']->map(function ($item, $index) use ($data) {
                $persentase = $data['maxTerjual'] > 0 ? round(($item->total_terjual / $data['maxTerjual']) * 100) : 0;
                return [
                    'rank' => $index + 1,
                    'nama' => $item->barang->nama ?? 'Tidak diketahui',
                    'foto' => ($item->barang && $item->barang->foto) ? asset('storage/' . $item->barang->foto) : null,
                    'total_terjual' => $item->total_terjual,
                    'persentase' => $persentase,
                ];
            }),
        ]);
    }

    /**
     * Export ringkasan laporan ke Excel (.xlsx asli dengan styling, bukan CSV).
     * Butuh package: composer require phpoffice/phpspreadsheet
     */
    public function exportExcel(Request $request)
    {
        $data = $this->getLaporanData($request->query('bulan'));
        $namaBulan = Carbon::parse($data['bulanIni'] . '-01')->translatedFormat('F Y');

        $hijau      = '2DB523';
        $hijauMuda  = 'E8F5E9';
        $abuTerang  = 'F5F5F7';
        $putih      = 'FFFFFF';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($this->kategoriLaporan ? 'Laporan Kantin' : 'Laporan Bisnis');

        // Lebar kolom
        $sheet->getColumnDimension('A')->setWidth(16);
        $sheet->getColumnDimension('B')->setWidth(22);
        $sheet->getColumnDimension('C')->setWidth(22);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(36);
        $sheet->getColumnDimension('F')->setWidth(18);
        $sheet->getColumnDimension('G')->setWidth(18);

        $row = 1;

        // ==== JUDUL ====
        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("A{$row}", $this->kategoriLaporan ? 'LAPORAN KANTIN TROLIA' : 'LAPORAN BISNIS TROLIA');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(16)->getColor()->setRGB($putih);
        $sheet->getStyle("A{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($hijau);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension($row)->setRowHeight(28);
        $row++;

        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("A{$row}", 'Periode: ' . $namaBulan);
        $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('666666');
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row += 2;

        // Freeze judul + periode supaya tetap kelihatan saat scroll ke bawah
        $sheet->freezePane('A3');

        // Helper lokal untuk bikin judul section
        $tulisSection = function (string $judul) use ($sheet, &$row, $hijau, $putih) {
            $sheet->mergeCells("A{$row}:C{$row}");
            $sheet->setCellValue("A{$row}", strtoupper($judul));
            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11)->getColor()->setRGB($putih);
            $sheet->getStyle("A{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($hijau);
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        };

        // Helper lokal untuk bikin baris metrik: label | nilai
        // $tipe: 'rupiah' -> angka asli diformat Rp #,##0 oleh Excel; 'angka' -> angka biasa rata kanan; 'teks' -> string biasa
        $tulisMetrik = function (string $label, $nilai, string $tipe = 'teks') use ($sheet, &$row, $abuTerang) {
            $sheet->mergeCells("A{$row}:B{$row}");
            $sheet->setCellValue("A{$row}", $label);
            $sheet->getStyle("A{$row}")->getFont()->setBold(false);
            $sheet->getStyle("C{$row}")->getFont()->setBold(true);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            if ($tipe === 'rupiah') {
                $sheet->setCellValue("C{$row}", $nilai); // angka asli (numeric), bukan string
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
            } elseif ($tipe === 'angka') {
                $sheet->setCellValue("C{$row}", $nilai);
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->setCellValueExplicit("C{$row}", $nilai, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }

            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:C{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($abuTerang);
            }
            $row++;
        };

        // ==== RINGKASAN BULAN TERPILIH ====
        $tulisSection('Ringkasan ' . $namaBulan);
        $tulisMetrik('Pendapatan', $data['pendapatanBulanIni'], 'rupiah');
        $tulisMetrik('Total Pesanan', $data['totalPesananBulanIni'], 'angka');
        $tulisMetrik('Barang Terlaris', $data['barangTerlarisBulanIni'], 'teks');
        $row++;

        // ==== RINGKASAN TOTAL KESELURUHAN ====
        $tulisSection('Ringkasan Total Keseluruhan (Sepanjang Waktu)');
        $tulisMetrik('Total Pendapatan', $data['totalPendapatanKeseluruhan'], 'rupiah');
        $tulisMetrik('Total Pendapatan COD', $data['totalCOD'], 'rupiah');
        $tulisMetrik('Total Pendapatan Cash (Tunai Langsung)', $data['totalCash'], 'rupiah');
        $tulisMetrik('Total Pendapatan Transfer Manual', $data['totalTransfer'], 'rupiah');
        $tulisMetrik('Total Pesanan', $data['totalPesananKeseluruhan'], 'angka');
        $tulisMetrik('Barang Terlaris', $data['barangTerlarisKeseluruhan'], 'teks');
        $row++;

        // ==== TOP 5 BARANG TERLARIS ====
        $tulisSection('Top 5 Barang Terlaris - ' . $namaBulan);

        // Header tabel
        $sheet->setCellValue("A{$row}", 'No');
        $sheet->setCellValue("B{$row}", 'Nama Barang');
        $sheet->setCellValue("C{$row}", 'Total Terjual');
        $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true)->getColor()->setRGB($putih);
        $sheet->getStyle("A{$row}:C{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($hijau);
        $sheet->getStyle("A{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        if ($data['topBarang']->isEmpty()) {
            $sheet->mergeCells("A{$row}:C{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada penjualan pada periode ini.');
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('999999');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        } else {
            foreach ($data['topBarang'] as $i => $item) {
                $sheet->setCellValue("A{$row}", $i + 1);
                $sheet->setCellValue("B{$row}", $item->barang->nama ?? '-');
                $sheet->setCellValue("C{$row}", $item->total_terjual);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                if ($i % 2 === 1) {
                    $sheet->getStyle("A{$row}:C{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($abuTerang);
                }
                $row++;
            }
        }

        $row++;

        $tulisSection('Daftar Transaksi - ' . $namaBulan);

        $sheet->setCellValue("A{$row}", 'No');
        $sheet->setCellValue("B{$row}", 'No. Transaksi');
        $sheet->setCellValue("C{$row}", 'Tanggal');
        $sheet->setCellValue("D{$row}", 'Nama');
        $sheet->setCellValue("E{$row}", 'No. Telepon');
        $sheet->setCellValue("F{$row}", 'Alamat');
        $sheet->setCellValue("G{$row}", 'Total');
        $sheet->getStyle("A{$row}:G{$row}")->getFont()->setBold(true)->getColor()->setRGB($putih);
        $sheet->getStyle("A{$row}:G{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($hijau);
        $sheet->getStyle("A{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        if ($data['daftarTransaksi']->isEmpty()) {
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada transaksi pada periode ini.');
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('999999');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        } else {
            foreach ($data['daftarTransaksi'] as $i => $item) {
                $sheet->setCellValue("A{$row}", $i + 1);
                $sheet->setCellValue("B{$row}", $item['nomor_transaksi']);
                $sheet->setCellValue("C{$row}", $item['tanggal']);
                $sheet->setCellValue("D{$row}", $item['nama']);
                $sheet->setCellValue("E{$row}", $item['telepon']);
                $sheet->setCellValue("F{$row}", $item['alamat']);
                $sheet->setCellValue("G{$row}", $item['total']);
                $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
                $sheet->getStyle("A{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("A{$row}:G{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
                if ($i % 2 === 1) {
                    $sheet->getStyle("A{$row}:G{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($abuTerang);
                }
                $row++;
            }
        }

        // ==== FOOTER: INFO DIGENERATE ====
        $row++;
        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue(
            "A{$row}",
            'Digenerate pada ' . now()->translatedFormat('d F Y, H:i') . ' oleh ' . (auth()->user()->name ?? 'Admin Trolia')
        );
        $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('AAAAAA');
        $row++;

        // Border tipis untuk seluruh area yang terisi (tidak termasuk baris footer)
        $sheet->getStyle("A1:G" . ($row - 2))->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E0E0E6');

        $jenisLaporan = $this->kategoriLaporan ? 'Kantin' : 'Bisnis';
        $filename = 'Laporan-' . $jenisLaporan . '-Trolia-' . Carbon::parse($data['bulanIni'] . '-01')->translatedFormat('F-Y') . '.xlsx';
        $tempPath = storage_path('app/' . $filename);

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Export ringkasan laporan ke PDF.
     * Butuh package: composer require barryvdh/laravel-dompdf
     */
    public function exportPdf(Request $request)
    {
        $data = $this->getLaporanData($request->query('bulan'));

        $pdf = Pdf::loadView('admin.laporan.pdf', $data);

        $namaBulan = \Carbon\Carbon::parse($data['bulanIni'] . '-01')->translatedFormat('F-Y');

        $jenisLaporan = $this->kategoriLaporan ? 'Kantin' : 'Bisnis';
        return $pdf->download('Laporan-' . $jenisLaporan . '-Trolia-' . $namaBulan . '.pdf');
    }
}