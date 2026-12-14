<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\DetailPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananTracking;
use App\Models\Toko;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\OngkirService;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    private OngkirService $ongkirService;

    public function __construct(OngkirService $ongkirService)
    {
        $this->ongkirService = $ongkirService;
    }
    /**
     * Display a listing of the resource.
     */
public function index(Request $request)
{
    $user = $request->user();

    // Kurir lihat pesanan yang statusnya dikirim
    if ($user->hasRole('kurir')) {
        $pesanans = Pesanan::with('detailPesanan.barang', 'user')
            ->where('status', 'dikirim')
            ->orderBy('created_at', 'desc')
            ->get();
        return response()->json($pesanans);
    }

    // Customer dan Mitra lihat pesanan milik sendiri
    $pesanans = Pesanan::with(['detailPesanan.barang', 'pembayaran'])
        ->where('user_id', $user->id)
        ->orderBy('created_at', 'desc')
        ->get();

    $toko = Toko::where('is_aktif', true)->first();
    $tokoData = $toko ? [
        'nama' => $toko->nama,
        'alamat' => $toko->alamat,
        'jam_operasional' => $toko->jam_buka && $toko->jam_tutup
            ? $toko->jam_buka . ' - ' . $toko->jam_tutup
            : null,
    ] : null;

    $result = $pesanans->map(function ($pesanan) use ($user, $tokoData) {
        $pesanan->detailPesanan->each(function ($detail) use ($user) {
            if ($detail->barang) {
                $detail->barang->harga = $detail->barang->hargaUntukUser($user);
            }
        });

        $firstDetail = $pesanan->detailPesanan->first();
        $firstBarang = $firstDetail?->barang;
        $fotoUrl = null;
        if ($firstBarang?->foto) {
            $fotoUrl = str_starts_with($firstBarang->foto, 'http')
                ? $firstBarang->foto
                : asset('storage/' . $firstBarang->foto);
        }

        return array_merge($pesanan->toArray(), [
            'first_product_id' => $firstBarang?->id ?? null,
            'first_product_name' => $firstBarang?->nama ?? null,
            'first_product_foto' => $fotoUrl,
            'first_product_qty' => $firstDetail?->jumlah ?? 0,
            'total_products' => $pesanan->detailPesanan->count(),
            'metode_pembayaran' => $pesanan->pembayaran?->metode ?? null,
            'toko' => $tokoData,
        ]);
    });

    return response()->json($result);
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $metodePembayaran = strtolower(trim((string) ($request->input('metode_pembayaran') ?? $request->input('metode') ?? '')));

        if ($metodePembayaran === 'cash') {
            $request->merge([
                'metode' => 'cash',
                'metode_pembayaran' => 'cash',
                'metode_pengiriman' => 'pickup',
            ]);
        } elseif ($metodePembayaran === 'cod') {
            $request->merge([
                'metode' => 'cod',
                'metode_pembayaran' => 'cod',
            ]);
        } elseif ($metodePembayaran === 'transfer') {
            $request->merge([
                'metode' => 'transfer',
                'metode_pembayaran' => 'transfer',
            ]);
        }

        $metodePembayaran = strtolower(trim((string) ($request->input('metode_pembayaran') ?? $request->input('metode') ?? '')));

        $validated = $request->validate([
            'alamat_pengiriman' => ['required', 'string'],
            'catatan' => ['nullable', 'string'],
            'ongkir' => ['nullable', 'numeric', 'min:0'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'metode_pengiriman' => ['required', 'string', 'in:pickup,delivery'],
            'kode_voucher' => ['nullable', 'string'],
            'items' => ['required', 'array'],
            'items.*.barang_id' => ['required', 'exists:barangs,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        if ($validated['metode_pengiriman'] === 'delivery') {
            if (!isset($validated['latitude']) || !isset($validated['longitude'])) {
                return response()->json([
                    'message' => 'Latitude dan longitude wajib diisi untuk metode pengiriman delivery.',
                ], 422);
            }
        }

        $totalHarga = 0;
        $items = $validated['items'];
        $itemsFormatted = [];

        foreach ($items as $item) {
            $barang = Barang::findOrFail($item['barang_id']);
            if (!$barang->is_aktif) {
                return response()->json([
                    'message' => "Produk \"{$barang->nama}\" sudah tidak tersedia dan tidak dapat dipesan.",
                ], 422);
            }

            $hargaUntukUser = $barang->hargaUntukUser($request->user());
            $totalHarga += $hargaUntukUser * $item['jumlah'];
            $itemsFormatted[] = [
                'barang_id' => $barang->id,
                'harga' => $hargaUntukUser,
                'qty' => $item['jumlah'],
            ];
        }

        $ongkir = 0;
        if ($validated['metode_pengiriman'] === 'delivery') {
            if ($request->user()->free_ongkir) {
                $ongkir = 0;
            } else {
                try {
                    $jarakKm = $this->ongkirService->hitungJarakKm(
                        $validated['latitude'],
                        $validated['longitude'],
                    );
                    $ongkir = $this->ongkirService->hitungTarifBerdasarkanJarak($jarakKm);
                } catch (\Exception $e) {
                    return response()->json([
                        'message' => 'Gagal menghitung ongkir: ' . $e->getMessage(),
                    ], 500);
                }
            }
        }

        $voucher = null;
        $diskonVoucher = 0;
        $kodeVoucher = trim((string) ($validated['kode_voucher'] ?? ''));

        if ($kodeVoucher !== '') {
            $voucher = Voucher::whereRaw('UPPER(kode) = ?', [strtoupper($kodeVoucher)])->first();

            if (! $voucher || ! $voucher->isValid()) {
                return response()->json([
                    'message' => 'Kode voucher tidak valid atau sudah tidak berlaku.',
                ], 422);
            }

            if ($voucher->sudahDipakaiOleh($request->user()->id)) {
                return response()->json([
                    'message' => 'Kamu sudah pernah menggunakan voucher ini.',
                ], 422);
            }

            if ($voucher->minimal_belanja !== null && $voucher->minimal_belanja !== '' && $totalHarga < (float) $voucher->minimal_belanja) {
                return response()->json([
                    'message' => 'Voucher ini butuh minimal belanja produk Rp' . number_format($voucher->minimal_belanja, 0, ',', '.') . ' (belum termasuk ongkir). Belanja produk kamu saat ini baru Rp' . number_format($totalHarga, 0, ',', '.') . '.',
                ], 422);
            }

            if ($voucher->jenis === 'ongkir' && $validated['metode_pengiriman'] === 'pickup') {
                return response()->json([
                    'message' => 'Voucher ini hanya berlaku untuk metode pengiriman Delivery.',
                ], 422);
            }

            if ($voucher->jenis === 'produk_tertentu') {
                $voucherBarangIds = $voucher->produks()->pluck('barang_id')->map(fn ($id) => (int) $id)->toArray();
                $itemBarangIds = array_map(fn ($item) => (int) $item['barang_id'], $itemsFormatted);

                if (!array_intersect($voucherBarangIds, $itemBarangIds)) {
                    return response()->json([
                        'message' => 'Voucher ini tidak berlaku untuk produk yang kamu pilih.',
                    ], 422);
                }
            }

            $diskonVoucher = $voucher->hitungDiskon($itemsFormatted, (float) $ongkir);
        }

        $toko = \App\Models\Toko::where('is_aktif', true)->first();
        $luarJamOperasional = false;

        $hariProses = 'hari ini';

        if ($toko && $toko->jam_buka && $toko->jam_tutup) {
            $sekarang = now()->setTimezone('Asia/Jakarta');
            $jamSekarang = $sekarang->format('H:i');

            $jamBuka = substr($toko->jam_buka, 0, 5);
            $jamTutup = substr($toko->jam_tutup, 0, 5);

            if ($jamSekarang < $jamBuka || $jamSekarang >= $jamTutup) {
                $luarJamOperasional = true;
            }

            if ($luarJamOperasional && $jamSekarang >= $jamTutup) {
                $hariProses = 'besok';
            }
        }

        DB::beginTransaction();

        try {
            $finalTotalHarga = max(0, $totalHarga + $ongkir - $diskonVoucher);

            if ($metodePembayaran === 'cash') {
                $statusAwalPesanan = 'diproses';
                $pesananMetode = 'cash';
            } elseif ($metodePembayaran === 'cod') {
                $statusAwalPesanan = 'diproses';
                $pesananMetode = 'cod';
            } elseif ($metodePembayaran === 'transfer') {
                $statusAwalPesanan = 'diproses';
                $pesananMetode = 'transfer';
            } else {
                $statusAwalPesanan = 'pending';
                $pesananMetode = $metodePembayaran ?: 'cod';
            }

            $pesanan = (new Pesanan())->forceFill([
                'user_id' => $request->user()->id,
                'status' => $statusAwalPesanan,
                'metode' => strtolower($pesananMetode),
                'metode_pembayaran' => strtolower($pesananMetode),
                'total_harga' => $finalTotalHarga,
                'ongkir' => $ongkir,
                'metode_pengiriman' => $validated['metode_pengiriman'],
                'alamat_pengiriman' => $validated['alamat_pengiriman'],
                'catatan' => $validated['catatan'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'voucher_id' => $voucher?->id,
                'diskon_voucher' => $diskonVoucher,
                'luar_jam_operasional' => $luarJamOperasional,
            ]);
            $pesanan->save();

            if ($luarJamOperasional) {
                PesananTracking::create([
                    'pesanan_id' => $pesanan->id,
                    'status' => 'pending',
                    'keterangan' => 'Pesanan dibuat di luar jam operasional toko. Akan mulai diproses ' . $hariProses . ' mulai jam ' . substr($toko->jam_buka, 0, 5) . ' WIB.',
                ]);
            }

            PesananTracking::create([
                'pesanan_id' => $pesanan->id,
                'status' => $statusAwalPesanan,
                'keterangan' => 'Pesanan berhasil dibuat dan menunggu konfirmasi',
            ]);

            foreach ($items as $item) {
                $barang = Barang::findOrFail($item['barang_id']);
                $hargaUntukUser = $barang->hargaUntukUser($request->user());

                $detail = (new DetailPesanan())->forceFill([
                    'pesanan_id' => $pesanan->id,
                    'barang_id' => $barang->id,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $hargaUntukUser,
                    'subtotal' => $hargaUntukUser * $item['jumlah'],
                ]);
                $detail->save();
                app(StockMovementService::class)->record(
                    (int) $barang->id,
                    'keluar',
                    (int) $item['jumlah'],
                    (int) $request->user()->id,
                    'Penjualan pesanan #' . ($pesanan->nomor_transaksi ?? $pesanan->id),
                );
            }

            if ($voucher) {
                VoucherUsage::create([
                    'voucher_id' => $voucher->id,
                    'user_id' => $request->user()->id,
                    'pesanan_id' => $pesanan->id,
                ]);
            }

            DB::commit();

            try {
                \App\Services\NotificationService::createPesananBaru($pesanan->id);
            } catch (\Throwable $notificationError) {
                Log::error('Gagal membuat notifikasi pesanan baru #' . $pesanan->id . ': ' . $notificationError->getMessage());
            }

            try {
                $pesanNotif = 'Pesanan ' . ($pesanan->nomor_transaksi ?? ('#' . $pesanan->id)) . ' berhasil dibuat dan menunggu diproses.';
                \App\Services\NotificationService::createUntukPelanggan(
                    $pesanan->user_id,
                    'status_pesanan',
                    'Pesanan Berhasil Dibuat',
                    $pesanNotif,
                    $pesanan->id,
                    'pesanan'
                );
            } catch (\Throwable $notificationError) {
                Log::error('Gagal membuat notifikasi pelanggan untuk pesanan #' . $pesanan->id . ': ' . $notificationError->getMessage());
            }

            $pesanan->load('detailPesanan.barang');
            $pesanan->detailPesanan->each(function ($detail) use ($request) {
                if ($detail->barang) {
                    $detail->barang->harga = $detail->barang->hargaUntukUser($request->user());
                }
            });

            return response()->json($pesanan, 201);
        } catch (ValidationException $e) {
            DB::rollBack();

            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Data pesanan tidak valid.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Gagal membuat pesanan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {
        $pesanan = Pesanan::with(['pembayaran', 'detailPesanan.barang'])->findOrFail($id);

        if ($pesanan->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $toko = Toko::where('is_aktif', true)->first();

        $pesanan->detailPesanan->each(function ($detail) use ($request) {
            if ($detail->barang) {
                $detail->barang->harga = $detail->barang->hargaUntukUser($request->user());
            }
        });

        $pesananArray = $pesanan->toArray();
        $pesananArray['metode_pembayaran'] = $pesanan->pembayaran?->metode ?? null;
        $pesananArray['kode_pengambilan'] = $pesanan->kode_pengambilan;
        $pesananArray['siap_diambil_at'] = $pesanan->siap_diambil_at;
        $pesananArray['toko'] = $toko ? [
            'nama' => $toko->nama,
            'alamat' => $toko->alamat,
            'jam_operasional' => $toko->jam_buka && $toko->jam_tutup
                ? $toko->jam_buka . ' - ' . $toko->jam_tutup
                : null,
        ] : null;

        return response()->json($pesananArray);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    public function batalkan(Request $request, string $id)
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $pesanan = Pesanan::findOrFail($id);
        $user = $request->user();

        if (!$user->hasRole('pelanggan') && !$user->hasRole('mitra')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($pesanan->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!in_array($pesanan->status, ['pending', 'diproses'])) {
            return response()->json([
                'message' => 'Pesanan tidak bisa dibatalkan pada status saat ini. Hubungi customer service jika pesanan sudah dikirim.',
            ], 409);
        }

        $pesanan->status = 'dibatalkan';
        $pesanan->alasan_pembatalan = $validated['alasan'];
        $pesanan->dibatalkan_oleh = $user->hasRole('mitra') ? 'mitra' : 'pelanggan';
        $pesanan->dibatalkan_at = now();
        $pesanan->save();

        $pesanan->load('detailPesanan');
        foreach ($pesanan->detailPesanan as $detail) {
            app(StockMovementService::class)->record(
                (int) $detail->barang_id,
                'masuk',
                (int) $detail->jumlah,
                (int) $user->id,
                'Pengembalian stok pesanan #' . ($pesanan->nomor_transaksi ?? $pesanan->id) . ' dibatalkan.',
            );
        }

        $this->tandaiRefundJikaPerlu($pesanan);

        PesananTracking::create([
            'pesanan_id' => $pesanan->id,
            'status' => 'dibatalkan',
            'keterangan' => 'Dibatalkan oleh ' . $pesanan->dibatalkan_oleh . '. Alasan: ' . $validated['alasan'],
        ]);

        \App\Services\NotificationService::notifPelangganStatusPesanan(
            $pesanan->user_id,
            $pesanan->id,
            'dibatalkan'
        );
        \App\Services\NotificationService::notifAdminPembatalanPesanan(
            $pesanan->id,
            $pesanan->nomor_transaksi,
            $pesanan->dibatalkan_oleh,
            $validated['alasan']
        );

        return response()->json([
            'message' => 'Pesanan berhasil dibatalkan',
            'pesanan' => $pesanan,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,diproses,dikirim,tiba,siap_diambil,selesai,dibatalkan'],
            'alasan' => ['required_if:status,dibatalkan', 'nullable', 'string', 'max:500'],
        ]);

        $pesanan = Pesanan::findOrFail($id);

        $user = $request->user();

        // Customer hanya bisa batalkan pesanan miliknya sendiri
        if ($user->hasRole('pelanggan')) {
            if ($pesanan->user_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            if ($validated['status'] !== 'dibatalkan') {
                return response()->json(['message' => 'Customer hanya bisa membatalkan pesanan'], 403);
            }
        }

        $statusLama = $pesanan->status;
        $statusBaru = $validated['status'];

        if ($statusLama !== $statusBaru) {
            if ($statusBaru === 'dibatalkan') {
                if (!in_array($statusLama, ['pending', 'diproses'])) {
                    return response()->json(['message' => 'Pesanan tidak bisa dibatalkan pada status saat ini'], 409);
                }

                $pesanan->alasan_pembatalan = $request->input('alasan');
                $pesanan->dibatalkan_oleh = $user->hasRole('mitra') ? 'mitra' : 'pelanggan';
                $pesanan->dibatalkan_at = now();

                $pesanan->load('detailPesanan');
                foreach ($pesanan->detailPesanan as $detail) {
                    app(StockMovementService::class)->record(
                        (int) $detail->barang_id,
                        'masuk',
                        (int) $detail->jumlah,
                        (int) $user->id,
                        'Pengembalian stok pesanan #' . ($pesanan->nomor_transaksi ?? $pesanan->id) . ' dibatalkan.',
                    );
                }

                $this->tandaiRefundJikaPerlu($pesanan);
            }

            $pesanan->status = $statusBaru;
            $pesanan->save();

            $keteranganMap = [
                'pending'    => 'Pesanan menunggu konfirmasi',
                'diproses'   => 'Pesanan sedang diproses oleh penjual',
                'dikirim'      => 'Pesanan sedang dalam perjalanan ke alamat kamu',
                'tiba'         => 'Kurir telah tiba di lokasi tujuan',
                'siap_diambil' => 'Pesanan siap diambil di toko',
                'selesai'      => 'Pesanan telah diterima. Terima kasih sudah berbelanja!',
                'dibatalkan'   => 'Pesanan telah dibatalkan',
            ];

            PesananTracking::create([
                'pesanan_id' => $pesanan->id,
                'status'     => $statusBaru,
                'keterangan' => $keteranganMap[$statusBaru] ?? 'Status diperbarui',
            ]);

            \App\Services\NotificationService::notifPelangganStatusPesanan(
                $pesanan->user_id,
                $pesanan->id,
                $statusBaru
            );

            if ($statusBaru === 'dibatalkan') {
                \App\Services\NotificationService::notifAdminPembatalanPesanan(
                    $pesanan->id,
                    $pesanan->nomor_transaksi,
                    $pesanan->dibatalkan_oleh,
                    $pesanan->alasan_pembatalan
                );
            }
        }

        return response()->json($pesanan);
    }

    private function tandaiRefundJikaPerlu(Pesanan $pesanan)
    {
        $pembayaran = Pembayaran::where('pesanan_id', $pesanan->id)->first();

        if ($pembayaran && $pembayaran->metode === 'transfer') {
            $pembayaran->status_refund = 'perlu_refund';
            $pembayaran->save();
        }
    }

    public function markSiapDiambil(Request $request, string $id)
    {
        if (!$request->user()->hasRole('mitra')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $pesanan = Pesanan::findOrFail($id);

        if ($pesanan->status !== 'diproses') {
            return response()->json([
                'message' => 'Pesanan tidak bisa ditandai siap diambil pada status saat ini',
            ], 409);
        }

        $kodePengambilan = $this->generateUniqueKodePengambilan();

        $pesanan->status = 'siap_diambil';
        $pesanan->kode_pengambilan = $kodePengambilan;
        $pesanan->siap_diambil_at = now();
        $pesanan->save();

        PesananTracking::create([
            'pesanan_id' => $pesanan->id,
            'status' => 'siap_diambil',
            'keterangan' => 'Pesanan siap diambil di toko. Kode pengambilan: ' . $kodePengambilan,
        ]);

        \App\Services\NotificationService::createUntukPelanggan(
            $pesanan->user_id,
            'status_pesanan',
            'Pesanan Siap Diambil',
            'Pesananmu udah siap diambil di toko! Kode: ' . $kodePengambilan,
            $pesanan->id,
            'pesanan'
        );

        return response()->json([
            'message' => 'Pesanan berhasil ditandai siap diambil',
            'kode_pengambilan' => $kodePengambilan,
            'pesanan' => $pesanan,
        ]);
    }

    public function verifikasiPengambilan(Request $request, string $id)
    {
        if (!$request->user()->hasRole('mitra')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'kode' => ['required', 'digits:6'],
        ]);

        $pesanan = Pesanan::findOrFail($id);

        if ($pesanan->status !== 'siap_diambil') {
            return response()->json([
                'message' => 'Pesanan belum siap diambil',
            ], 409);
        }

        if ((string) $validated['kode'] !== (string) $pesanan->kode_pengambilan) {
            return response()->json([
                'message' => 'Kode pengambilan salah',
            ], 422);
        }

        $pesanan->status = 'selesai';
        $pesanan->diambil_at = now();
        $pesanan->save();

        PesananTracking::create([
            'pesanan_id' => $pesanan->id,
            'status' => 'selesai',
            'keterangan' => 'Pesanan telah diambil oleh pelanggan',
        ]);

        $pembayaran = Pembayaran::where('pesanan_id', $pesanan->id)->first();
        if ($pembayaran && $pembayaran->metode === 'cash' && $pembayaran->status !== 'sudah_bayar') {
            $pembayaran->status = 'sudah_bayar';
            $pembayaran->save();
        }

        \App\Services\NotificationService::createUntukPelanggan(
            $pesanan->user_id,
            'status_pesanan',
            'Pesanan Selesai',
            'Pesanan selesai, terima kasih!',
            $pesanan->id,
            'pesanan'
        );

        return response()->json([
            'message' => 'Pengambilan berhasil diverifikasi',
            'pesanan' => $pesanan,
        ]);
    }

    private function generateUniqueKodePengambilan(): string
    {
        do {
            $kode = (string) random_int(100000, 999999);
        } while (Pesanan::where('kode_pengambilan', $kode)->exists());

        return $kode;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $pesanan = Pesanan::findOrFail($id);
        $pesanan->delete();

        return response()->json(['message' => 'Pesanan berhasil dihapus']);
    }

    /**
     * Get tracking history for a pesanan.
     */
    public function tracking(Request $request, string $id)
    {
        $pesanan = Pesanan::with('trackings')->findOrFail($id);

        if ($pesanan->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'pesanan_id' => $pesanan->id,
            'status'     => $pesanan->status,
            'trackings'  => $pesanan->trackings,
        ]);
    }
}
