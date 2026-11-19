<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KurirPengiriman;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananTracking;
use App\Models\Toko;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Picqer\Barcode\BarcodeGeneratorPNG;

class PesananController extends Controller
{
    private const MANUAL_ROLE_BY_TIER = [
        'bronze' => 'pelanggan',
        'silver' => 'mitra',
        'gold' => 'karyawan',
    ];

    public function index()
    {
        $pesanans = Pesanan::with(['user.roles', 'detailPesanan', 'pembayaran'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50);

        $pageOffset = ($pesanans->currentPage() - 1) * $pesanans->perPage();

        return view('admin.pesanan.index', compact('pesanans', 'pageOffset'));
    }

    public function searchUser(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));
        $selectedRole = in_array($role, ['pelanggan', 'mitra'], true) ? $role : null;

        if ($query === '' && $selectedRole === null) {
            return response()->json([]);
        }

        $users = User::query();

        if ($query !== '') {
            $users->where(function ($q) use ($query) {
                $q->where('name', 'like', '%' . $query . '%')
                    ->orWhere('whatsapp', 'like', '%' . $query . '%')
                    ->orWhere('email', 'like', '%' . $query . '%');
            });
        }

        if ($selectedRole !== null) {
            $users->whereHas('roles', function ($q) use ($selectedRole) {
                $q->where('name', $selectedRole);
            });
        } else {
            $users->whereHas('roles', function ($q) {
                $q->whereIn('name', ['pelanggan', 'mitra']);
            });
        }

        $users = $users->limit($selectedRole !== null ? 20 : 10)->get([
            'id', 'name', 'whatsapp', 'email', 'member_tier',
        ]);

        $result = $users->map(function ($user) {
            $role = $user->roles->first(fn ($role) => in_array($role->name, ['pelanggan', 'mitra'], true))?->name ?? 'pelanggan';

            return [
                'id' => $user->id,
                'name' => $user->name,
                'whatsapp' => $user->whatsapp,
                'email' => $user->email,
                'role' => $role,
                'member_tier' => $user->member_tier ?? 'bronze',
            ];
        })->values()->all();

        return response()->json($result);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:akun_terdaftar,manual'],
            'user_id' => ['required_if:mode,akun_terdaftar', 'nullable', 'exists:users,id'],
            'nama_pembeli_manual' => ['required_if:mode,manual', 'nullable', 'string', 'max:255'],
            'member_tier_manual' => ['required', 'in:bronze,silver,gold'],
            'whatsapp_pembeli_manual' => ['nullable', 'string', 'max:20'],
            'email_pembeli_manual' => ['nullable', 'email', 'max:255'],
            'metode_pembayaran' => ['required', 'in:cash,transfer'],
            'items_json' => ['required', 'string'],
            'bukti_transfer' => ['nullable', 'image', 'max:2048'],
            'tanggal_transaksi' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $items = json_decode($request->input('items_json', '[]'), true);
        if (!is_array($items)) {
            return response()->json([
                'success' => false,
                'message' => 'Format items tidak valid.',
            ], 422);
        }

        $validatedItems = validator(['items' => $items], [
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['required', 'exists:barangs,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan' => ['nullable', 'numeric', 'min:0'],
        ])->validate()['items'];

        $mode = $validated['mode'];
        $userId = null;
        $memberTierUntukHarga = $validated['member_tier_manual'];
        $namaPembeli = $validated['nama_pembeli_manual'] ?? null;
        $whatsapp = $validated['whatsapp_pembeli_manual'] ?? null;
        $email = $validated['email_pembeli_manual'] ?? null;

        if ($mode === 'akun_terdaftar') {
            $user = User::findOrFail($validated['user_id']);
            $userId = $user->id;
            $namaPembeli = $user->name;
            $whatsapp = $user->whatsapp;
            $email = $user->email;
            $memberTierUntukHarga = in_array($user->member_tier ?? 'bronze', ['bronze', 'silver', 'gold'], true)
                ? $user->member_tier
                : 'bronze';
        } elseif ($mode === 'manual') {
            $userId = null;
            $namaPembeli = $validated['nama_pembeli_manual'];
            $whatsapp = $validated['whatsapp_pembeli_manual'] ?? null;
            $email = $validated['email_pembeli_manual'] ?? null;
            $memberTierUntukHarga = $validated['member_tier_manual'];
        }

        $rolePembeliManual = self::MANUAL_ROLE_BY_TIER[$memberTierUntukHarga];

        DB::beginTransaction();
        try {
            $totalHarga = 0;
            $itemsFormatted = [];

            foreach ($validatedItems as $item) {
                $barang = \App\Models\Barang::findOrFail($item['barang_id']);

                if (!$barang->is_aktif) {
                    throw new \Exception("Produk \"{$barang->nama}\" sudah tidak aktif.");
                }

                $stokBarang = \App\Models\StokBarang::where('barang_id', $barang->id)->first();
                $stokTersedia = $stokBarang->jumlah ?? 0;

                if ($stokTersedia < $item['jumlah']) {
                    throw new \Exception("Stok \"{$barang->nama}\" tidak cukup. Tersedia: {$stokTersedia}, diminta: {$item['jumlah']}.");
                }

                $hargaSatuan = !empty($item['harga_satuan'])
                    ? (float) $item['harga_satuan']
                    : $barang->hargaBerdasarkanTier($memberTierUntukHarga);
                $subtotal = $hargaSatuan * $item['jumlah'];
                $totalHarga += $subtotal;

                $itemsFormatted[] = [
                    'barang' => $barang,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $hargaSatuan,
                    'subtotal' => $subtotal,
                ];
            }

            $tanggalTransaksi = \Carbon\Carbon::parse($validated['tanggal_transaksi'])
                ->setTimeFrom(now());

            $pesanan = (new \App\Models\Pesanan())->forceFill([
                'user_id' => $userId,
                'nama_pembeli_manual' => $namaPembeli,
                'role_pembeli_manual' => $rolePembeliManual,
                'tipe_harga' => $memberTierUntukHarga,
                'whatsapp_pembeli_manual' => $whatsapp,
                'email_pembeli_manual' => $email,
                'dibuat_oleh_admin_id' => auth()->id(),
                'status' => 'selesai',
                'total_harga' => $totalHarga,
                'ongkir' => 0,
                'metode_pengiriman' => 'pickup',
                'alamat_pengiriman' => 'Ambil di Toko (Manual)',
                'diambil_at' => $tanggalTransaksi,
                'created_at' => $tanggalTransaksi,
                'updated_at' => $tanggalTransaksi,
            ]);
            $pesanan->save();

            foreach ($itemsFormatted as $item) {
                \App\Models\DetailPesanan::create([
                    'pesanan_id' => $pesanan->id,
                    'barang_id' => $item['barang']->id,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal' => $item['subtotal'],
                ]);

                \App\Models\StokBarang::where('barang_id', $item['barang']->id)
                    ->decrement('jumlah', $item['jumlah']);
            }

            $buktiPath = null;
            if ($validated['metode_pembayaran'] === 'transfer' && $request->hasFile('bukti_transfer')) {
                $buktiPath = $request->file('bukti_transfer')->store('bukti_transfer', 'public');
            }

            (new \App\Models\Pembayaran())->forceFill([
                'pesanan_id' => $pesanan->id,
                'metode' => $validated['metode_pembayaran'],
                'status' => 'sudah_bayar',
                'jumlah' => $totalHarga,
                'bukti_transfer' => $buktiPath,
                'created_at' => $tanggalTransaksi,
                'updated_at' => $tanggalTransaksi,
            ])->save();

            \App\Models\PesananTracking::create([
                'pesanan_id' => $pesanan->id,
                'status' => 'selesai',
                'keterangan' => 'Pesanan manual dibuat oleh admin untuk pembeli: ' . $namaPembeli,
                'created_at' => $tanggalTransaksi,
                'updated_at' => $tanggalTransaksi,
            ]);

            DB::commit();

            if ($userId !== null) {
                try {
                    \App\Services\NotificationService::createUntukPelanggan(
                        $userId,
                        'pesanan_baru',
                        'Pesanan Baru',
                        'Pesanan ' . $pesanan->nomor_transaksi . ' telah dibuat oleh admin.',
                        $pesanan->id,
                        'pesanan'
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi pesanan baru: ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Pesanan manual berhasil dibuat',
                'pesanan_id' => $pesanan->id,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function show(Pesanan $pesanan)
    {
        $pesanan->load(['user.roles', 'detailPesanan.barang', 'pembayaran', 'kurirPengiriman.kurir']);

        $kurirs = User::whereHas('roles', function ($q) {
            $q->where('name', 'kurir');
        })->get(['id', 'name']);

        $toko = Toko::where('is_aktif', true)->first();

        return view('admin.pesanan.show', compact('pesanan', 'kurirs', 'toko'));
    }

    public function invoice(Pesanan $pesanan)
    {
        $pesanan->load(['detailPesanan.barang', 'pembayaran']);
        $toko = Toko::where('is_aktif', true)->first();

        $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
        $barcodePng = $generator->getBarcode($pesanan->nomor_transaksi, $generator::TYPE_CODE_128, 2, 60);
        $barcodeBase64 = base64_encode($barcodePng);

        $logoPath = public_path('images/trolia_logo.png');
        $logoBase64 = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('admin.pesanan.invoice', compact('pesanan', 'toko', 'barcodeBase64', 'logoBase64'));
        $lebarStruk = 340;
        $jumlahItem = $pesanan->detailPesanan->count();
        $tinggiDasar = 850;
        $tinggiPerItem = 26;
        $tinggiStruk = $tinggiDasar + ($jumlahItem * $tinggiPerItem);

        $pdf->setPaper([0, 0, $lebarStruk, $tinggiStruk], 'portrait');

        return $pdf->download('Invoice-' . $pesanan->nomor_transaksi . '.pdf');
    }

    public function pickupIndex()
    {
        $diproses = Pesanan::with(['user.roles'])
            ->whereRaw('LOWER(TRIM(alamat_pengiriman)) = ?', ['ambil di toko'])
            ->where('status', 'diproses')
            ->orderByDesc('id')
            ->get();

        $siapDiambil = Pesanan::with(['user.roles'])
            ->whereRaw('LOWER(TRIM(alamat_pengiriman)) = ?', ['ambil di toko'])
            ->where('status', 'siap_diambil')
            ->orderByDesc('id')
            ->get();

        return view('admin.pesanan.pickup', compact('diproses', 'siapDiambil'));
    }

    public function markSiapDiambil(Pesanan $pesanan)
    {
        if (!$this->isPickupOrder($pesanan)) {
            return back()->with('error', 'Hanya pesanan dengan metode Ambil di Toko yang bisa diproses di halaman ini.');
        }

        if ($pesanan->status !== 'diproses') {
            return back()->with('error', 'Pesanan tidak bisa ditandai siap diambil pada status saat ini.');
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

        return redirect()->route('admin.pesanan.pickup')
            ->with('success', 'Pesanan berhasil ditandai siap diambil. Kode pengambilan: ' . $kodePengambilan);
    }

    public function verifikasiPengambilan(Request $request, Pesanan $pesanan)
    {
        if (!$this->isPickupOrder($pesanan)) {
            return back()->with('error', 'Hanya pesanan dengan metode Ambil di Toko yang bisa diverifikasi di halaman ini.');
        }

        $request->validate([
            'kode' => ['required', 'digits:6'],
        ]);

        if ($pesanan->status !== 'siap_diambil') {
            return back()->with('error', 'Pesanan belum siap diambil.');
        }

        if ((string) $request->kode !== (string) $pesanan->kode_pengambilan) {
            return back()
                ->with('error', 'Kode pengambilan salah. Silakan cek kembali kode yang diberikan pelanggan.')
                ->with('open_verify_modal', $pesanan->id);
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

        return redirect()->route('admin.pesanan.pickup')
            ->with('success', 'Pengambilan berhasil diverifikasi.');
    }

    public function edit(Pesanan $pesanan)
    {
        $pesanan->load([
            'user',
            'pembayaran',
            'detailPesanan.barang.fotos',
            'adminPembuat',
            'kurirPengiriman.kurir',
        ]);

        $statusLabelMap = [
            'pending'      => 'Pending',
            'diproses'     => 'Diproses',
            'dikirim'      => 'Dikirim',
            'tiba'         => 'Tiba di Lokasi',
            'siap_diambil' => 'Siap Diambil',
            'selesai'      => 'Selesai',
            'dibatalkan'   => 'Dibatalkan',
        ];

        return view('admin.pesanan.edit', compact('pesanan', 'statusLabelMap'));
    }

public function update(Request $request, Pesanan $pesanan)
    {
        $request->validate([
            'status' => 'required|in:pending,diproses,dikirim,tiba,siap_diambil,selesai,dibatalkan',
            'alasan_pembatalan' => 'nullable|string|max:500',
            'nama_pembeli_manual' => 'nullable|string|max:255',
            'whatsapp_pembeli_manual' => 'nullable|string|max:50',
            'email_pembeli_manual' => 'nullable|email|max:255',
            'metode_pengiriman' => 'nullable|in:pickup,delivery',
            'alamat_pengiriman' => 'nullable|string|max:1000',
            'ongkir' => 'nullable|numeric|min:0',
            'catatan' => 'nullable|string|max:1000',
            'metode_pembayaran' => 'nullable|in:cash,transfer',
            'status_pembayaran' => 'nullable|in:belum_bayar,sudah_bayar',
        ]);

        $statusBaru = $request->status;

        // Update data pembeli manual jika ada
        if ($request->has('nama_pembeli_manual')) {
            $pesanan->nama_pembeli_manual = $request->nama_pembeli_manual;
        }
        if ($request->has('whatsapp_pembeli_manual')) {
            $pesanan->whatsapp_pembeli_manual = $request->whatsapp_pembeli_manual;
        }
        if ($request->has('email_pembeli_manual')) {
            $pesanan->email_pembeli_manual = $request->email_pembeli_manual;
        }

        // Update informasi pengiriman & catatan
        if ($request->has('metode_pengiriman')) {
            $pesanan->metode_pengiriman = $request->metode_pengiriman;
        }
        if ($request->has('alamat_pengiriman')) {
            $pesanan->alamat_pengiriman = $request->alamat_pengiriman;
        }
        if ($request->has('catatan')) {
            $pesanan->catatan = $request->catatan;
        }

        // Update ongkir & hitung ulang total jika diisi
        if ($request->filled('ongkir')) {
            $pesanan->ongkir = (float)$request->ongkir;
            $pesanan->load('detailPesanan');
            $subtotalBarang = $pesanan->detailPesanan->sum('subtotal');
            $pesanan->total_harga = max(0, $subtotalBarang + $pesanan->ongkir - (float)($pesanan->diskon_voucher ?? 0));
        }

        // Update metode pembayaran jika diisi
        if ($request->filled('metode_pembayaran')) {
            $pesanan->metode_pembayaran = $request->metode_pembayaran;
            $pesanan->metode = $request->metode_pembayaran;
        }

        // Sinkronkan data tabel pembayarans jika ada
        $pembayaran = Pembayaran::where('pesanan_id', $pesanan->id)->first();
        if ($pembayaran) {
            if ($request->filled('status_pembayaran')) {
                $pembayaran->status = $request->status_pembayaran;
            }
            if ($request->filled('metode_pembayaran')) {
                $pembayaran->metode = $request->metode_pembayaran;
            }
            $pembayaran->jumlah = $pesanan->total_harga;
            $pembayaran->save();
        }

        if ($request->filled('alasan_pembatalan')) {
            $pesanan->alasan_pembatalan = $request->alasan_pembatalan;
        }

        if ($pesanan->status !== $statusBaru) {
            if ($statusBaru === 'dibatalkan' && $pesanan->status !== 'dibatalkan') {
                $pesanan->load('detailPesanan');
                foreach ($pesanan->detailPesanan as $detail) {
                    \App\Models\StokBarang::where('barang_id', $detail->barang_id)
                        ->increment('jumlah', $detail->jumlah);
                }

                if (empty($pesanan->alasan_pembatalan)) {
                    $pesanan->alasan_pembatalan = $request->filled('alasan_pembatalan') 
                        ? $request->alasan_pembatalan 
                        : 'Dibatalkan oleh Admin';
                }
                $pesanan->dibatalkan_oleh = 'admin';
                $pesanan->dibatalkan_at = now();

                if ($pembayaran && $pembayaran->metode === 'transfer') {
                    $pembayaran->status_refund = 'perlu_refund';
                    $pembayaran->save();
                }
            }

            $pesanan->status = $statusBaru;

            if ($statusBaru === 'selesai') {
                if ($pembayaran && $pembayaran->metode === 'cash' && $pembayaran->status !== 'sudah_bayar') {
                    $pembayaran->status = 'sudah_bayar';
                    $pembayaran->save();
                }
            }

            $keteranganMap = [
                'pending'      => 'Pesanan berhasil dibuat dan menunggu konfirmasi',
                'diproses'     => 'Pesanan dikonfirmasi dan sedang diproses oleh penjual',
                'dikirim'      => 'Pesanan sedang dalam perjalanan ke alamat kamu',
                'tiba'         => 'Kurir telah tiba di lokasi tujuan',
                'siap_diambil' => 'Pesanan siap diambil di toko',
                'selesai'      => 'Pesanan telah diterima. Terima kasih sudah berbelanja!',
                'dibatalkan'   => 'Pesanan telah dibatalkan',
            ];

            \App\Models\PesananTracking::create([
                'pesanan_id'  => $pesanan->id,
                'status'      => $statusBaru,
                'keterangan'  => $keteranganMap[$statusBaru] ?? 'Status diperbarui',
            ]);

            // Sinkronkan status ke kurir_pengiriman jika pesanan ini punya kurir yang ditugaskan
            $statusKurirMap = [
                'dikirim' => 'menuju_lokasi',
                'tiba'    => 'tiba',
                'selesai' => 'selesai',
            ];

            if (isset($statusKurirMap[$statusBaru])) {
                $kurirPengiriman = KurirPengiriman::where('pesanan_id', $pesanan->id)
                    ->latest('id')
                    ->first();

                if ($kurirPengiriman && $kurirPengiriman->status !== 'ditolak') {
                    $kurirPengiriman->status = $statusKurirMap[$statusBaru];
                    $kurirPengiriman->save();
                }
            }

            \App\Services\NotificationService::notifPelangganStatusPesanan(
                $pesanan->user_id,
                $pesanan->id,
                $statusBaru
            );
        }

        $pesanan->save();

        return redirect('/admin/pesanan')->with('success', 'Pesanan ' . $pesanan->nomor_transaksi . ' berhasil diperbarui!');
    }

    public function tandaiRefund(Request $request, Pesanan $pesanan)
    {
        $request->validate([
            'catatan_refund' => ['required', 'string', 'max:500'],
        ]);

        $pembayaran = Pembayaran::where('pesanan_id', $pesanan->id)->first();

        if (!$pembayaran || $pembayaran->status_refund !== 'perlu_refund') {
            return back()->with('error', 'Pesanan ini tidak memiliki refund yang perlu diproses.');
        }

        $pembayaran->status_refund = 'sudah_direfund';
        $pembayaran->catatan_refund = $request->catatan_refund;
        $pembayaran->direfund_at = now();
        $pembayaran->direfund_oleh = auth()->id();
        $pembayaran->save();

        return back()->with('success', 'Refund berhasil ditandai selesai.');
    }

    private function isPickupOrder(Pesanan $pesanan): bool
    {
        $alamat = strtolower(trim((string) ($pesanan->alamat_pengiriman ?? '')));

        return $alamat === 'ambil di toko';
    }

    private function generateUniqueKodePengambilan(): string
    {
        do {
            $kode = (string) random_int(100000, 999999);
        } while (Pesanan::where('kode_pengambilan', $kode)->exists());

        return $kode;
    }

    public function data(Request $request)
    {
        $page = $request->query('page', 1);
        $perPage = 50;

        // Load only the current pagination page so polling remains page-aware.
        $pesanans = Pesanan::with(['user.roles', 'pembayaran'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $statusLabelMap = [
            'pending' => 'Pending',
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'tiba' => 'Tiba di Lokasi',
            'siap_diambil' => 'Siap Diambil',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];

        $payload = collect($pesanans->items())
            ->map(function($p) use ($statusLabelMap) {
                $userRole = null;
                if ($p->user) {
                    $userRole = $p->user->roles->pluck('name')->first() ?? null;
                } elseif ($p->role_pembeli_manual) {
                    $userRole = $p->role_pembeli_manual;
                }

                return [
                    'id' => $p->id,
                    'nomor_transaksi' => $p->nomor_transaksi,
                    'nama_user' => $p->user->name ?? ($p->nama_pembeli_manual ?? '-'),
                    'user_role' => $userRole,
                    'role_pembeli_manual' => $p->role_pembeli_manual,
                    'alamat_pengiriman' => $p->alamat_pengiriman ?? '',
                    'is_pickup' => $p->metode_pengiriman === 'pickup',
                    'total_harga' => $p->total_harga ?? 0,
                    'status' => $p->status,
                    'status_label' => $statusLabelMap[$p->status] ?? ucfirst($p->status),
                    'perlu_refund' => ($p->pembayaran && $p->pembayaran->status_refund === 'perlu_refund'),
                    'luar_jam_operasional' => (bool) $p->luar_jam_operasional,
                    'tanggal' => $p->created_at->format('d M Y, H:i'),
                    'is_manual' => !is_null($p->dibuat_oleh_admin_id),
                    'detail_url' => route('admin.pesanan.show', $p->id),
                ];
            });

        return response()->json([
            'data' => $payload,
            'current_page' => $pesanans->currentPage(),
            'per_page' => $pesanans->perPage(),
            'total' => $pesanans->total(),
        ]);
    }

    public function detailData(Pesanan $pesanan)
    {
        $pesanan->load(['pembayaran', 'kurirPengiriman.kurir']);

        $statusLabelMap = [
            'pending' => 'Pending',
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'tiba' => 'Tiba di Lokasi',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];

        $kurirStatusLabelMap = [
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi Kurir',
            'diterima' => 'Diterima Kurir',
            'ditolak' => 'Ditolak',
            'menuju_lokasi' => 'Menuju Lokasi',
            'tiba' => 'Tiba di Lokasi',
            'selesai' => 'Selesai',
        ];

        return response()->json([
            'status' => $pesanan->status,
            'status_label' => $statusLabelMap[$pesanan->status] ?? ucfirst($pesanan->status),
            'pembayaran_status' => $pesanan->pembayaran->status ?? 'belum_bayar',
            'pembayaran_metode' => $pesanan->pembayaran->metode ?? null,
            'alamat_pengiriman' => $pesanan->alamat_pengiriman ?? '',
            'metode_pengiriman' => $pesanan->metode_pengiriman,
            'kurir' => $pesanan->kurirPengiriman ? [
                'nama' => $pesanan->kurirPengiriman->kurir->name ?? '-',
                'status' => $pesanan->kurirPengiriman->status,
                'status_label' => $kurirStatusLabelMap[$pesanan->kurirPengiriman->status] ?? ucfirst($pesanan->kurirPengiriman->status),
            ] : null,
        ]);
    }

    public function destroy(Pesanan $pesanan)
    {
        $nomorTransaksi = $pesanan->nomor_transaksi;

        DB::beginTransaction();
        try {
            $pesanan->load(['detailPesanan', 'pembayaran']);

            // Kembalikan stok jika pesanan belum dibatalkan (saat dibatalkan sebelumnya, stok sudah direstore)
            if ($pesanan->status !== 'dibatalkan') {
                foreach ($pesanan->detailPesanan as $detail) {
                    \App\Models\StokBarang::where('barang_id', $detail->barang_id)
                        ->increment('jumlah', $detail->jumlah);
                }
            }

            // Hapus bukti transfer file jika ada
            if ($pesanan->pembayaran && $pesanan->pembayaran->bukti_transfer) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pesanan->pembayaran->bukti_transfer);
            }

            // Hapus relasi terkait
            $pesanan->detailPesanan()->delete();
            $pesanan->trackings()->delete();
            if ($pesanan->pembayaran) {
                $pesanan->pembayaran->delete();
            }
            if ($pesanan->kurirPengiriman) {
                $pesanan->kurirPengiriman->delete();
            }

            // Hapus pesanan
            $pesanan->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Pesanan {$nomorTransaksi} berhasil dihapus.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus pesanan: ' . $e->getMessage(),
            ], 500);
        }
    }
}