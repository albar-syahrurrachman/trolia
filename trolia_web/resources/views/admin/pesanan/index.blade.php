@extends('admin.layouts.app')
@section('title', 'Daftar Pesanan')
@section('content')

<style>
    .pesanan-table { border-collapse: collapse; width: 100%; }
    .pesanan-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .pesanan-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .pesanan-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .pesanan-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .pesanan-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .pesanan-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .btn-detail {
        width: 32px; height: 32px; border-radius: 50%;
        background: #EEF2FF; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #4e73df; text-decoration: none;
        transition: background 0.15s, transform 0.15s;
        flex-shrink: 0;
    }
    .btn-detail:hover { background: #4e73df; color: #fff; transform: translateY(-1px); }
    .btn-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FEF3C7; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #D97706; text-decoration: none;
        transition: background 0.15s, color 0.15s, transform 0.15s;
        flex-shrink: 0;
    }
    .btn-edit:hover { background: #D97706; color: #fff; transform: translateY(-1px); }

    .btn-delete {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FEE2E2; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #DC2626; text-decoration: none;
        transition: background 0.15s, color 0.15s, transform 0.15s;
        flex-shrink: 0;
        cursor: pointer;
    }
    .btn-delete:hover { background: #DC2626; color: #fff; transform: translateY(-1px); }
    .status-badge {
        border-radius: 20px; padding: 4px 12px;
        font-size: 11.5px; font-weight: 600;
        display: inline-block;
    }
    .method-badge { border-radius: 12px; padding: 4px 10px; font-size: 11px; font-weight:700; display:inline-block; }
    .method-delivery { background:#E3F2FD; color:#0D47A1; }
    .method-pickup { background:#E8F5E9; color:#1B5E20; }
    .badge-refund {
        display: none; background:#FFEBEE; color:#B71C1C; border-radius:12px;
        padding:3px 10px; font-size:10.5px; font-weight:700; margin-left:4px;
    }
    .btn-luarjam-icon {
        display: none; border: none; background: none; padding: 0;
        margin-left: 6px; cursor: pointer; vertical-align: middle;
    }
    .btn-luarjam-icon:hover i { opacity: 0.75; }
    .luarjam-popup {
        display: none; position: absolute; top: 26px; left: 0; z-index: 20;
        background: #fff; border: 1px solid #FFB300; border-radius: 8px;
        padding: 6px 10px; font-size: 11.5px; white-space: nowrap;
        color: #F57F17; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .pagination {
        justify-content: flex-end;
        margin-top: 16px;
    }
    .pagination .page-link {
        color: #2DB523;
        border-radius: 999px;
        border: 1px solid #2DB523;
        margin: 0 0.15rem;
        padding: 0.45rem 0.85rem;
    }
    .pagination .page-item.active .page-link {
        background: #2DB523;
        border-color: #2DB523;
        color: #fff;
        box-shadow: none;
    }
    .pagination .page-link:hover {
        background: rgba(45,181,35,0.1);
    }
    .pagination .page-item.disabled .page-link {
        color: #999;
        border-color: #e0e0e0;
        cursor: not-allowed;
    }
</style>

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Daftar Pesanan</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola semua pesanan pelanggan</p>
    </div>
    <div style="display:flex;align-items:center;gap:12px;">
        <div id="js-total-pesanan-box" style="background:#E8F5E9;padding:8px 14px;border-radius:8px;font-size:13px;color:#2DB523;font-weight:600;">
            <i class="bi bi-bag"></i> Total: {{ $pesanans->total() }} pesanan
        </div>
        <button type="button" class="btn" style="background:#2DB523;color:#fff;border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;border:none;cursor:pointer;" data-bs-toggle="modal" data-bs-target="#buatPesananManualModal">
            <i class="bi bi-plus-circle"></i> Buat Pesanan Manual
        </button>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success d-flex align-items-center gap-2 mb-3" style="border-radius:10px; border:none; background:#E8F5E9; color:#1B5E20; font-weight:600;">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-3" style="border-radius:10px; border:none; background:#FFEBEE; color:#B71C1C; font-weight:600;">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
    </div>
@endif

{{-- Table Card --}}
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($pesanans->isEmpty())
        <div class="card-body">
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <i class="bi bi-bag" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Tidak ada pesanan saat ini.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="pesanan-table">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>Tanggal</th>
                        <th>ID Transaksi</th>
                        <th>Nama</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Total Harga</th>
                        <th style="width:115px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                        @foreach($pesanans as $index => $pesanan)
                        @php
                            $statusStyle = match($pesanan->status) {
                                'pending' => 'background:#FFB800;color:#333;',
                                'diproses' => 'background:#17A2B8;color:#fff;',
                                'dikirim' => 'background:#007BFF;color:#fff;',
                                'tiba' => 'background:#D0E8FF;color:#0D47A1;',
                                'siap_diambil' => 'background:#FFF8E1;color:#FFA000;',
                                'selesai' => 'background:#28A745;color:#fff;',
                                'dibatalkan' => 'background:#DC3545;color:#fff;',
                                default => 'background:#999;color:#fff;'
                            };
                            $statusLabelMap = [
                                'pending' => 'Pending',
                                'diproses' => 'Diproses',
                                'dikirim' => 'Dikirim',
                                'tiba' => 'Tiba di Lokasi',
                                'siap_diambil' => 'Siap Diambil',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan',
                            ];
                            $statusLabel = $statusLabelMap[$pesanan->status] ?? ucfirst($pesanan->status);
                        @endphp
                        <tr data-pesanan-id="{{ $pesanan->id }}">
                            <td>{{ ($pesanans->firstItem() ?? 0) + $index }}</td>
                            <td style="color:#888;font-size:13px;">{{ $pesanan->created_at->format('d M Y, H:i') }}</td>
                            <td style="font-weight:600;color:#1a1a2e;white-space:nowrap;">
                                <i class="bi {{ is_null($pesanan->dibuat_oleh_admin_id) ? 'bi-phone' : 'bi-pencil-square' }}" title="{{ is_null($pesanan->dibuat_oleh_admin_id) ? 'Dari Aplikasi' : 'Pesanan Manual' }}" style="color:#aaa;font-size:12px;margin-right:4px;"></i>{{ $pesanan->nomor_transaksi }}
                            </td>
                            <td style="color:#666;">
                                {{ $pesanan->user->name ?? ($pesanan->nama_pembeli_manual ?? '-') }}
                            </td>
                            @php $isPickup = $pesanan->metode_pengiriman === 'pickup'; @endphp
                            <td>
                                <span class="method-badge {{ $isPickup ? 'method-pickup' : 'method-delivery' }}">
                                    {{ $isPickup ? 'Pickup' : 'Delivery' }}
                                </span>
                            </td>
                            @php $perluRefund = $pesanan->pembayaran && $pesanan->pembayaran->status_refund === 'perlu_refund'; @endphp
                            <td style="position:relative;white-space:nowrap;">
                                <span class="status-badge js-status-badge" data-status="{{ $pesanan->status }}" style="{{ $statusStyle }}">
                                    {{ $statusLabel }}
                                </span>
                                <span class="badge js-refund-badge badge-refund" data-refund="{{ $perluRefund ? 'perlu_refund' : 'tidak_perlu' }}" style="{{ $perluRefund ? 'display:inline-block;' : '' }}">
                                    <i class="bi bi-exclamation-triangle-fill"></i> Perlu Refund
                                </span>
                                <button type="button" class="btn-luarjam-icon js-luarjam-badge" data-luarjam="{{ $pesanan->luar_jam_operasional ? 'true' : 'false' }}" title="Diluar jam operasional" style="{{ $pesanan->luar_jam_operasional ? 'display:inline-block;' : '' }}">
                                    <i class="bi bi-clock-fill" style="color:#F57F17;font-size:14px;"></i>
                                </button>
                                <div class="luarjam-popup">⏰ Diluar Jam Operasional</div>
                            </td>
                            <td style="color:#2DB523;font-weight:600;">Rp {{ number_format($pesanan->total_harga ?? 0, 0, ',', '.') }}</td>
                            <td>
                                <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                                    <a href="/admin/pesanan/{{ $pesanan->id }}" class="btn-detail" title="Lihat Detail">
                                        <i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 17px;"></i>
                                    </a>
                                    <a href="/admin/pesanan/{{ $pesanan->id }}/edit" class="btn-edit" title="Edit Pesanan">
                                        <i class="bi bi-pencil" style="font-size: 14px;"></i>
                                    </a>
                                    <button type="button" class="btn-delete" title="Hapus Pesanan" onclick="konfirmasiHapusPesanan({{ $pesanan->id }}, '{{ $pesanan->nomor_transaksi }}')">
                                        <i class="bi bi-trash3" style="font-size: 15px;"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4">
            {!! $pesanans->links() !!}
        </div>
    @endif
</div>

<div class="modal fade" id="buatPesananManualModal" tabindex="-1" aria-labelledby="buatPesananManualModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;">
            <div class="modal-header" style="border-bottom:none;">
                <h5 class="modal-title" id="buatPesananManualModalLabel">Buat Pesanan Manual</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pb-4 pt-0">
                <form id="formPesananManual">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <label class="form-label">Mode Pembeli</label>
                            <div class="btn-group w-100" role="group" aria-label="Mode pembeli">
                                <input type="radio" class="btn-check" name="mode" id="mode_manual" value="manual" checked>
                                <label class="btn btn-outline-success" for="mode_manual">Input Manual</label>

                                <input type="radio" class="btn-check" name="mode" id="mode_akun_terdaftar" value="akun_terdaftar">
                                <label class="btn btn-outline-success" for="mode_akun_terdaftar">Akun Terdaftar</label>
                            </div>
                            <input type="hidden" name="user_id" id="selected_user_id" value="">
                            <input type="hidden" id="selected_user_tier" value="bronze">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4" id="manualBuyerNameWrap">
                            <label for="nama_pembeli_manual" class="form-label">Nama Pembeli</label>
                            <input type="text" id="nama_pembeli_manual" name="nama_pembeli_manual" class="form-control" maxlength="255">
                        </div>
                        <div class="col-md-4" id="registeredUserSearchWrap" style="display:none; position:relative;">
                            <label for="cari_akun_input" class="form-label">Cari Akun</label>
                            <input type="text" id="cari_akun_input" class="form-control" placeholder="Klik untuk pilih akun Pelanggan" autocomplete="off">
                            <div id="searchUserResults" class="list-group position-absolute w-100 mt-1 shadow-sm" style="z-index:20;display:none;max-height:220px;overflow:auto;border-radius:10px;border:1px solid #e5e7eb;background:#fff;"></div>
                        </div>
                        <div class="col-md-4">
                            <label for="metode_pembayaran" class="form-label">Metode Pembayaran</label>
                            <select id="metode_pembayaran" name="metode_pembayaran" class="form-select" required>
                                <option value="cash">Cash</option>
                                <option value="transfer">Transfer Manual</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="tanggal_transaksi" class="form-label">Tanggal Transaksi</label>
                            <input type="date" id="tanggal_transaksi" name="tanggal_transaksi" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3" id="buktiTransferWrapper" style="display:none;">
                        <label for="bukti_transfer_manual" class="form-label">Bukti Transfer (Opsional)</label>
                        <input type="file" id="bukti_transfer_manual" name="bukti_transfer" class="form-control" accept="image/*">
                        <small class="text-muted" style="font-size:12px;">Opsional. Bisa diisi jika ingin menyimpan bukti transfer sebagai arsip.</small>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="member_tier_manual" class="form-label">Tier Member</label>
                            <select id="member_tier_manual" name="member_tier_manual" class="form-select" required>
                                <option value="bronze">Bronze (Pelanggan Biasa)</option>
                                <option value="silver">Silver (Mitra)</option>
                                <option value="gold">Gold (Karyawan)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="whatsapp_pembeli_manual" class="form-label">Nomor HP (Opsional)</label>
                            <input type="text" id="whatsapp_pembeli_manual" name="whatsapp_pembeli_manual" class="form-control" placeholder="Contoh: 08123456789">
                        </div>
                        <div class="col-md-4">
                            <label for="email_pembeli_manual" class="form-label">Email (Opsional)</label>
                            <input type="email" id="email_pembeli_manual" name="email_pembeli_manual" class="form-control" placeholder="contoh@gmail.com">
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0" style="font-weight:700;">Daftar Produk</h6>
                            <button type="button" class="btn btn-sm" id="tambahBarisProduk" style="background:#2DB523;color:#fff;border-radius:8px;">+ Tambah Produk</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" style="border-radius:12px;overflow:hidden;">
                                <thead style="background:#F8F9FA;">
                                    <tr>
                                        <th style="width:30%;">Produk</th>
                                        <th style="width:12%;">Jumlah</th>
                                        <th style="width:18%;">Harga Satuan</th>
                                        <th style="width:18%;">Subtotal</th>
                                        <th style="width:8%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="manualOrderItemsBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 p-3" style="background:#F6F9F1;border-radius:16px;">
                        <div>
                            <p class="mb-1 text-muted" style="font-size:13px;">Total Keseluruhan</p>
                            <h4 class="mb-0" id="manualOrderGrandTotal">Rp 0</h4>
                        </div>
                        <button type="submit" class="btn" style="background:#2DB523;color:#fff;border-radius:12px;padding:12px 28px;font-weight:700;">Buat Pesanan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Pesanan --}}
<div class="modal fade" id="hapusPesananModal" tabindex="-1" aria-labelledby="hapusPesananModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content" style="border-radius: 18px; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.15);">
            <div class="modal-body text-center p-4">
                <div style="width: 58px; height: 58px; border-radius: 50%; background: #FEE2E2; color: #DC2626; display: inline-flex; align-items: center; justify-content: center; font-size: 26px; margin-bottom: 16px;">
                    <i class="bi bi-trash3-fill"></i>
                </div>
                <h5 style="font-weight: 700; color: #1a1a2e; margin-bottom: 8px;">Hapus Pesanan?</h5>
                <p style="color: #64748B; font-size: 13.5px; line-height: 1.5; margin-bottom: 22px;">
                    Apakah Anda yakin ingin menghapus pesanan <strong id="hapusNomorTransaksi" style="color: #1a1a2e;"></strong>?
                    <br><span style="font-size: 12px; color: #94A3B8;">Stok produk akan otomatis dikembalikan ke inventaris toko.</span>
                </p>
                <div style="display: flex; gap: 10px; justify-content: center;">
                    <button type="button" class="btn" data-bs-dismiss="modal" style="background: #F1F5F9; color: #475569; font-weight: 600; padding: 9px 20px; border-radius: 10px; font-size: 13.5px; border: none;">
                        Batal
                    </button>
                    <button type="button" id="btnKonfirmasiHapus" onclick="eksekusiHapusPesanan()" class="btn" style="background: #DC2626; color: #fff; font-weight: 600; padding: 9px 22px; border-radius: 10px; font-size: 13.5px; border: none; display: inline-flex; align-items: center; gap: 6px;">
                        <span id="btnHapusSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        <span id="btnHapusText">Ya, Hapus</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const statusStyleMap = {
        'pending': 'background:#FFB800;color:#333;',
        'diproses': 'background:#17A2B8;color:#fff;',
        'dikirim': 'background:#007BFF;color:#fff;',
        'tiba': 'background:#D0E8FF;color:#0D47A1;',
        'siap_diambil': 'background:#FFF8E1;color:#FFA000;',
        'selesai': 'background:#28A745;color:#fff;',
        'dibatalkan': 'background:#DC3545;color:#fff;',
    };
    const currentPage = {{ $pesanans->currentPage() }};
    const isFirstPage = currentPage === 1;
    const perPage = {{ $pesanans->perPage() }};
    const pageOffset = {{ $pageOffset }};
    async function refreshPesananList() {
        try {
            const response = await fetch('{{ route("admin.pesanan.data") }}?page=' + currentPage, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const raw = await response.json();
            const data = raw.data || [];
            const total = raw.total ?? data.length;

            let tbody = document.querySelector('.pesanan-table tbody');
            const totalEl = document.getElementById('js-total-pesanan-box');

            let newInserted = 0;
            const pendingInserts = [];

            data.forEach(function(item) {
                const row = document.querySelector('tr[data-pesanan-id="' + item.id + '"]');
                if (row) {
                    const badge = row.querySelector('.js-status-badge');
                    if (badge && badge.getAttribute('data-status') !== item.status) {
                        badge.setAttribute('data-status', item.status);
                        badge.textContent = item.status_label;
                        badge.style.cssText = statusStyleMap[item.status] || 'background:#999;color:#fff;';
                    }

                    const refundBadge = row.querySelector('.js-refund-badge');
                    if (refundBadge) {
                        refundBadge.dataset.refund = item.perlu_refund ? 'perlu_refund' : 'tidak_perlu';
                        refundBadge.style.display = item.perlu_refund ? 'inline-block' : 'none';
                    }

                    const luarJamBadge = row.querySelector('.js-luarjam-badge');
                    if (luarJamBadge) {
                        luarJamBadge.dataset.luarjam = item.luar_jam_operasional ? 'true' : 'false';
                        luarJamBadge.style.display = item.luar_jam_operasional ? 'inline-block' : 'none';
                        if (!item.luar_jam_operasional) {
                            const popup = luarJamBadge.nextElementSibling;
                            if (popup && popup.classList.contains('luarjam-popup')) {
                                popup.style.display = 'none';
                            }
                        }
                    }
                } else if (isFirstPage) {
                    pendingInserts.push(item);
                }
            });

            if (pendingInserts.length > 0) {
                if (!tbody) {
                    const cards = document.querySelectorAll('.card');
                    let targetCard = null;
                    cards.forEach(function(c) {
                        if (c.querySelector('.pesanan-table') || (c.textContent && c.textContent.includes('Tidak ada pesanan saat ini'))) {
                            targetCard = c;
                        }
                    });

                    if (targetCard) {
                        const tableHtml = '\n                        <div class="table-responsive">\n                            <table class="pesanan-table">\n                                <thead>\n                                    <tr>\n                                        <th style="width:50px;">No</th>\n                                        <th>Tanggal</th>\n                                        <th>ID Transaksi</th>\n                                        <th>Nama</th>\n                                        <th>Metode</th>\n                                        <th>Status</th>\n                                        <th>Total Harga</th>\n                                        <th style="width:115px;text-align:center;">Aksi</th>\n                                    </tr>\n                                </thead>\n                                <tbody>\n                                </tbody>\n                            </table>\n                        </div>\n                    ';
                        targetCard.innerHTML = tableHtml;
                        tbody = targetCard.querySelector('.pesanan-table tbody');
                    } else {
                        return;
                    }
                }

                pendingInserts.forEach(function(item) {
                    if (!tbody) return;

                    const formattedTotal = 'Rp ' + Number(item.total_harga).toLocaleString('id-ID');
                    const sourceIconHtml = item.is_manual
                        ? '<i class="bi bi-pencil-square" title="Pesanan Manual" style="color:#aaa;font-size:12px;margin-right:4px;"></i>'
                        : '<i class="bi bi-phone" title="Dari Aplikasi" style="color:#aaa;font-size:12px;margin-right:4px;"></i>';
                    const statusStyle = statusStyleMap[item.status] || 'background:#999;color:#fff;';
                    const methodBadgeHtml = item.is_pickup
                        ? '<span class="method-badge method-pickup">Pickup</span>'
                        : '<span class="method-badge method-delivery">Delivery</span>';

                    const refundHtml = '<span class="badge js-refund-badge badge-refund" data-refund="' + (item.perlu_refund ? 'perlu_refund' : 'tidak_perlu') + '" style="' + (item.perlu_refund ? 'display:inline-block;' : '') + '"><i class="bi bi-exclamation-triangle-fill"></i> Perlu Refund</span>';
                    const luarJamHtml = '<button type="button" class="btn-luarjam-icon js-luarjam-badge" data-luarjam="' + (item.luar_jam_operasional ? 'true' : 'false') + '" title="Diluar jam operasional" style="' + (item.luar_jam_operasional ? 'display:inline-block;' : '') + '"><i class="bi bi-clock-fill" style="color:#F57F17;font-size:14px;"></i></button><div class="luarjam-popup">⏰ Diluar Jam Operasional</div>';

                    const trHtml = '<tr data-pesanan-id="' + item.id + '">'
                        + '<td></td>'
                        + '<td style="color:#888;font-size:13px;">' + escapeHtml(item.tanggal) + '</td>'
                        + '<td style="font-weight:600;color:#1a1a2e;white-space:nowrap;">' + sourceIconHtml + escapeHtml(item.nomor_transaksi) + '</td>'
                        + '<td style="color:#666;">' + escapeHtml(item.nama_user || '-') + '</td>'
                        + '<td>' + methodBadgeHtml + '</td>'
                        + '<td style="position:relative;white-space:nowrap;"><span class="status-badge js-status-badge" data-status="' + item.status + '" style="' + statusStyle + '">' + escapeHtml(item.status_label) + '</span>'
                        + refundHtml
                        + luarJamHtml
                        + '</td>'
                        + '<td style="color:#2DB523;font-weight:600;">' + formattedTotal + '</td>'
                        + '<td><div style="display:flex;align-items:center;justify-content:center;gap:6px;"><a href="' + escapeHtml(item.detail_url) + '" class="btn-detail" title="Lihat Detail"><i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 17px;"></i></a><a href="/admin/pesanan/' + item.id + '/edit" class="btn-edit" title="Edit Pesanan"><i class="bi bi-pencil" style="font-size: 14px;"></i></a><button type="button" class="btn-delete" title="Hapus Pesanan" onclick="konfirmasiHapusPesanan(' + item.id + ', \'' + escapeHtml(item.nomor_transaksi) + '\')"><i class="bi bi-trash3" style="font-size: 15px;"></i></button></div></td>'
                        + '</tr>';

                    tbody.insertAdjacentHTML('afterbegin', trHtml);
                    const insertedRow = tbody.querySelector('tr[data-pesanan-id="' + item.id + '"]');
                    if (insertedRow) {
                        try {
                            insertedRow.style.backgroundColor = '#FFF9E0';
                            insertedRow.style.transition = 'background-color 1s ease';
                            setTimeout(function() {
                                insertedRow.style.backgroundColor = '';
                            }, 3000);
                        } catch (e) {
                            // ignore DOM style errors
                        }
                    }
                    newInserted++;
                });
            }

            if (newInserted > 0 && isFirstPage && tbody) {
                const rows = tbody.querySelectorAll('tr');
                const extraCount = rows.length - perPage;
                if (extraCount > 0) {
                    for (let i = 0; i < extraCount; i++) {
                        const lastRow = tbody.querySelector('tr:last-child');
                        if (lastRow) {
                            lastRow.remove();
                        }
                    }
                }
            }

            // Re-number all rows in current tbody from top to bottom, using global page offset.
            try {
                const allRows = tbody.querySelectorAll('tr');
                allRows.forEach(function(r, idx) {
                    const firstTd = r.querySelector('td');
                    if (firstTd) firstTd.textContent = String(pageOffset + idx + 1);
                });
            } catch (e) {
                // ignore numbering errors
            }

            // Update total count displayed using authoritative response total.
            if (totalEl) {
                totalEl.innerHTML = '<i class="bi bi-bag"></i> Total: ' + total + ' pesanan';
            }

        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    // Simple HTML escaper to avoid accidental HTML injection from responses
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    setInterval(refreshPesananList, 10000);
})();
</script>

<script>
    const manualOrderState = {
        products: [],
        rows: [],
    };

    function getTodayDateString() {
        const today = new Date();
        return today.toISOString().split('T')[0];
    }

    function formatCurrency(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function parseCurrency(value) {
        if (value === null || value === undefined) {
            return 0;
        }
        const digits = String(value).replace(/[^0-9]/g, '');
        return Number(digits) || 0;
    }

    function getActiveTier() {
        const mode = document.querySelector('input[name="mode"]:checked')?.value || 'manual';
        const tierSelect = document.getElementById('member_tier_manual');

        if (mode === 'akun_terdaftar') {
            const selectedUserTier = (document.getElementById('selected_user_tier')?.value || 'bronze').toLowerCase();
            return ['bronze', 'silver', 'gold'].includes(selectedUserTier) ? selectedUserTier : 'bronze';
        }

        return tierSelect && ['bronze', 'silver', 'gold'].includes(tierSelect.value)
            ? tierSelect.value
            : 'bronze';
    }

    function getSelectedProductPrice(productOrOption) {
        if (!productOrOption) {
            return 0;
        }

        const tier = getActiveTier();
        const basePrice = Number(productOrOption.harga ?? productOrOption.dataset?.harga ?? 0);

        if (tier === 'silver') {
            return Number(productOrOption.harga_silver ?? productOrOption.dataset?.hargaSilver ?? basePrice);
        }

        if (tier === 'gold') {
            return Number(productOrOption.harga_gold ?? productOrOption.dataset?.hargaGold ?? basePrice);
        }

        return basePrice;
    }

    function syncManualOrderRowPrices() {
        refreshProductDropdownLabels();
        if (!manualOrderState.rows.length) return;

        manualOrderState.rows.forEach((row, index) => {
            if (!row.barang_id || row.is_manual_price) return;

            const selectEl = document.querySelectorAll('#manualOrderItemsBody select[name="barang_id"]')[index];
            if (!selectEl) return;

            const selectedOption = selectEl.selectedOptions[0] || null;
            const product = manualOrderState.products.find(p => Number(p.id) === Number(row.barang_id));
            const nextPrice = getSelectedProductPrice(selectedOption || product);

            row.harga_satuan = Number(nextPrice) || 0;
            row.subtotal = row.harga_satuan * Number(row.jumlah || 1);

            const targetRow = document.querySelectorAll('#manualOrderItemsBody tr')[index];
            if (!targetRow) return;

            const jumlahEl = targetRow.querySelector('input[name="jumlah"]');
            const hargaEl = targetRow.querySelector('input[name="harga_satuan"]');
            const subtotalEl = targetRow.querySelector('input[readonly]');

            if (jumlahEl) jumlahEl.value = row.jumlah || 1;
            if (hargaEl) hargaEl.value = formatCurrency(row.harga_satuan || 0);
            if (subtotalEl) subtotalEl.value = formatCurrency(row.subtotal || 0);
        });

        updateManualOrderTotal();
    }

    function getRegisteredUserRole() {
        return '';
    }

    function updateRegisteredUserPlaceholder() {
        const input = document.getElementById('cari_akun_input');
        if (!input) return;
        input.placeholder = 'Cari akun Pelanggan atau Mitra';
    }

    function clearSelectedRegisteredUser(resetPrices = false) {
        const selectedUserId = document.getElementById('selected_user_id');
        const selectedUserTier = document.getElementById('selected_user_tier');
        const namaInput = document.getElementById('nama_pembeli_manual');
        const whatsappInput = document.getElementById('whatsapp_pembeli_manual');
        const emailInput = document.getElementById('email_pembeli_manual');
        const tierSelect = document.getElementById('member_tier_manual');
        if (selectedUserId) selectedUserId.value = '';
        if (selectedUserTier) selectedUserTier.value = 'bronze';
        if (namaInput) namaInput.value = '';
        if (whatsappInput) whatsappInput.value = '';
        if (emailInput) emailInput.value = '';
        if (tierSelect) {
            tierSelect.disabled = true;
            tierSelect.value = 'bronze';
        }

        if (resetPrices) {
            manualOrderState.rows.forEach((row) => {
                row.is_manual_price = false;
            });
            syncManualOrderRowPrices();
        }
    }

    function toggleModePembeli() {
        const mode = document.querySelector('input[name="mode"]:checked')?.value || 'manual';
        const manualBuyerNameWrap = document.getElementById('manualBuyerNameWrap');
        const registeredUserSearchWrap = document.getElementById('registeredUserSearchWrap');
        const namaInput = document.getElementById('nama_pembeli_manual');
        const whatsappInput = document.getElementById('whatsapp_pembeli_manual');
        const emailInput = document.getElementById('email_pembeli_manual');
        const selectedUserTier = document.getElementById('selected_user_tier');
        const tierSelect = document.getElementById('member_tier_manual');

        if (mode === 'akun_terdaftar') {
            if (manualBuyerNameWrap) manualBuyerNameWrap.style.display = 'none';
            if (registeredUserSearchWrap) registeredUserSearchWrap.style.display = 'block';
            if (namaInput) namaInput.required = false;
            if (whatsappInput) whatsappInput.readOnly = true;
            if (emailInput) emailInput.readOnly = true;

            if (tierSelect) {
                tierSelect.disabled = true;
                if (selectedUserTier && selectedUserTier.value) {
                    tierSelect.value = selectedUserTier.value;
                }
            }
            updateRegisteredUserPlaceholder();
        } else {
            clearSelectedRegisteredUser();
            if (manualBuyerNameWrap) manualBuyerNameWrap.style.display = 'block';
            if (registeredUserSearchWrap) registeredUserSearchWrap.style.display = 'none';
            if (namaInput) namaInput.required = true;
            if (whatsappInput) whatsappInput.readOnly = false;
            if (emailInput) emailInput.readOnly = false;
            if (tierSelect) {
                tierSelect.disabled = false;
            }
        }

        syncManualOrderRowPrices();
    }

    function resetManualOrderForm() {
        manualOrderState.rows = [];
        document.getElementById('selected_user_id').value = '';
        document.getElementById('selected_user_tier').value = 'bronze';
        document.getElementById('nama_pembeli_manual').value = '';
        document.getElementById('whatsapp_pembeli_manual').value = '';
        document.getElementById('email_pembeli_manual').value = '';
        document.getElementById('metode_pembayaran').value = 'cash';
        document.getElementById('member_tier_manual').value = 'bronze';
        document.getElementById('cari_akun_input').value = '';
        document.getElementById('searchUserResults').innerHTML = '';
        document.getElementById('searchUserResults').style.display = 'none';
        const buktiInput = document.getElementById('bukti_transfer_manual');
        if (buktiInput) {
            buktiInput.value = '';
        }
        const tanggalInput = document.getElementById('tanggal_transaksi');
        if (tanggalInput) {
            const today = getTodayDateString();
            tanggalInput.max = today;
            tanggalInput.value = today;
        }
        document.querySelectorAll('input[name="mode"]').forEach((radio) => {
            radio.checked = radio.value === 'manual';
        });
        toggleModePembeli();
        renderManualOrderRows();
        updateManualOrderTotal();
        toggleBuktiTransferWrapper();
    }

    function updateManualOrderTotal() {
        let total = 0;
        manualOrderState.rows.forEach((row) => {
            total += Number(row.subtotal || 0);
        });
        document.getElementById('manualOrderGrandTotal').textContent = formatCurrency(total);
    }

    function toggleBuktiTransferWrapper() {
        const metode = document.getElementById('metode_pembayaran').value;
        const wrapper = document.getElementById('buktiTransferWrapper');
        const input = document.getElementById('bukti_transfer_manual');

        if (!wrapper || !input) {
            return;
        }

        if (metode === 'transfer') {
            wrapper.style.display = 'block';
        } else {
            wrapper.style.display = 'none';
            input.value = '';
        }
    }

    function refreshProductDropdownLabels() {
        const selects = document.querySelectorAll('#manualOrderItemsBody select[name="barang_id"]');
        if (!selects.length) return;

        selects.forEach((selectEl) => {
            const currentValue = selectEl.value;
            const options = Array.from(selectEl.querySelectorAll('option'));

            options.forEach((option) => {
                if (!option.value) return;
                const product = manualOrderState.products.find((item) => Number(item.id) === Number(option.value));
                if (!product) return;

                const label = `${product.nama} - ${formatCurrency(getSelectedProductPrice(product))} (Stok: ${product.stok})`;
                option.textContent = label;
            });

            if (currentValue) {
                selectEl.value = currentValue;
            }
        });
    }

    function renderManualOrderRows() {
        const tbody = document.getElementById('manualOrderItemsBody');
        if (!tbody) return;

        tbody.innerHTML = '';

        if (manualOrderState.rows.length === 0) {
            manualOrderState.rows.push({ barang_id: null, jumlah: 1, harga_satuan: 0, subtotal: 0, is_manual_price: false });
        }

        manualOrderState.rows.forEach((row, index) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <select class="form-select form-select-sm" data-row-index="${index}" name="barang_id" style="border-radius:10px;" required>
                        <option value="">Pilih produk</option>
                        ${manualOrderState.products.map((product) => `
                            <option value="${product.id}" data-harga="${product.harga}" data-harga-silver="${product.harga_silver ?? product.harga}" data-harga-gold="${product.harga_gold ?? product.harga}" data-stok="${product.stok}">
                                ${product.nama} - ${formatCurrency(getSelectedProductPrice(product))} (Stok: ${product.stok})
                            </option>
                        `).join('')}
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm" data-row-index="${index}" name="jumlah" min="1" value="${row.jumlah}" style="border-radius:10px;" required>
                </td>
                <td>
                    <input type="text" inputmode="numeric" class="form-control form-control-sm" data-row-index="${index}" name="harga_satuan" value="${formatCurrency(row.harga_satuan)}" style="border-radius:10px;" required>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm" value="${formatCurrency(row.subtotal)}" readonly style="border-radius:10px;background:#F8F9FA;">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" style="border-radius:8px;" onclick="removeManualOrderRow(${index})" ${manualOrderState.rows.length === 1 ? 'disabled' : ''}>
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);

            const selectEl = tr.querySelector('select[name="barang_id"]');
            const jumlahEl = tr.querySelector('input[name="jumlah"]');
            const hargaEl = tr.querySelector('input[name="harga_satuan"]');

            if (row.barang_id) {
                selectEl.value = String(row.barang_id);
            }

            selectEl.addEventListener('change', function () {
                const selectedOption = this.selectedOptions[0];
                const rowIndex = Number(this.dataset.rowIndex);
                const nextPrice = getSelectedProductPrice(selectedOption || manualOrderState.products.find(product => Number(product.id) === Number(this.value)));

                manualOrderState.rows[rowIndex].barang_id = selectedOption ? Number(selectedOption.value) : null;
                manualOrderState.rows[rowIndex].is_manual_price = false;
                manualOrderState.rows[rowIndex].jumlah = Math.max(1, Number(manualOrderState.rows[rowIndex].jumlah) || 1);
                manualOrderState.rows[rowIndex].harga_satuan = Number(nextPrice) || 0;
                manualOrderState.rows[rowIndex].subtotal = manualOrderState.rows[rowIndex].harga_satuan * manualOrderState.rows[rowIndex].jumlah;

                jumlahEl.value = manualOrderState.rows[rowIndex].jumlah;
                hargaEl.value = formatCurrency(manualOrderState.rows[rowIndex].harga_satuan);
                tr.querySelector('input[readonly]').value = formatCurrency(manualOrderState.rows[rowIndex].subtotal);
                updateManualOrderTotal();
            });

            jumlahEl.addEventListener('input', function () {
                const rowIndex = Number(this.dataset.rowIndex);
                const jumlah = Math.max(1, Number(this.value) || 1);
                manualOrderState.rows[rowIndex].jumlah = jumlah;
                const selected = document.querySelectorAll('#manualOrderItemsBody select[name="barang_id"]')[rowIndex]?.selectedOptions[0];
                const product = manualOrderState.products.find((item) => Number(item.id) === Number(manualOrderState.rows[rowIndex].barang_id));
                const basePrice = manualOrderState.rows[rowIndex].is_manual_price
                    ? manualOrderState.rows[rowIndex].harga_satuan
                    : getSelectedProductPrice(selected || product);

                manualOrderState.rows[rowIndex].harga_satuan = Number(basePrice) || 0;
                manualOrderState.rows[rowIndex].subtotal = jumlah * manualOrderState.rows[rowIndex].harga_satuan;
                tr.querySelector('input[readonly]').value = formatCurrency(manualOrderState.rows[rowIndex].subtotal);
                updateManualOrderTotal();
            });

            hargaEl.addEventListener('input', function () {
                const rowIndex = Number(this.dataset.rowIndex);
                const harga = Math.max(0, parseCurrency(this.value));
                manualOrderState.rows[rowIndex].harga_satuan = harga;
                manualOrderState.rows[rowIndex].is_manual_price = true;
                manualOrderState.rows[rowIndex].subtotal = harga * Number(jumlahEl.value || 1);
                this.value = formatCurrency(harga);
                tr.querySelector('input[readonly]').value = formatCurrency(manualOrderState.rows[rowIndex].subtotal);
                updateManualOrderTotal();
            });
        });

        refreshProductDropdownLabels();
        updateManualOrderTotal();
    }

    function removeManualOrderRow(index) {
        if (manualOrderState.rows.length === 1) {
            return;
        }
        manualOrderState.rows.splice(index, 1);
        renderManualOrderRows();
    }

    function addManualOrderRow() {
        manualOrderState.rows.push({ barang_id: null, jumlah: 1, harga_satuan: 0, subtotal: 0, is_manual_price: false });
        renderManualOrderRows();
    }

    async function loadManualOrderProducts() {
        if (manualOrderState.products.length > 0) {
            return;
        }

        try {
            const response = await fetch('{{ route("admin.barang.data") }}', { headers: { 'Accept': 'application/json' } });
            if (!response.ok) {
                throw new Error('Gagal memuat daftar produk.');
            }
            const data = await response.json();
            manualOrderState.products = Array.isArray(data) ? data.filter((p) => p.is_aktif) : [];
            renderManualOrderRows();
        } catch (error) {
            showToast(error.message || 'Gagal memuat produk.', 'error');
        }
    }

    async function fetchRegisteredUsers(query = '', role = getRegisteredUserRole()) {
        const resultsWrap = document.getElementById('searchUserResults');
        if (!resultsWrap) return;

        try {
            const params = new URLSearchParams();
            if (query) {
                params.set('q', query);
            }
            if (role) {
                params.set('role', role);
            }

            const response = await fetch('{{ route("admin.pesanan.search-user") }}?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Gagal mencari akun.');
            }

            const results = await response.json();
            if (!Array.isArray(results) || results.length === 0) {
                resultsWrap.innerHTML = '<div class="list-group-item text-muted">Tidak ada akun untuk role ini.</div>';
                resultsWrap.style.display = 'block';
                return;
            }

            resultsWrap.innerHTML = results.map((user) => `
                <button type="button" class="list-group-item list-group-item-action" data-user-id="${user.id}" data-user-name="${user.name}" data-user-whatsapp="${user.whatsapp || ''}" data-user-email="${user.email || ''}" data-user-tier="${user.member_tier || 'bronze'}">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">${user.name}</div>
                            <small class="text-muted">${user.role}</small>
                        </div>
                        <small class="text-muted">${user.whatsapp || '-'}</small>
                    </div>
                </button>
            `).join('');

            resultsWrap.style.display = 'block';

            resultsWrap.querySelectorAll('[data-user-id]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById('selected_user_id').value = button.dataset.userId;
                    document.getElementById('selected_user_tier').value = button.dataset.userTier || 'bronze';
                    document.getElementById('nama_pembeli_manual').value = button.dataset.userName;
                    document.getElementById('whatsapp_pembeli_manual').value = button.dataset.userWhatsapp || '';
                    document.getElementById('email_pembeli_manual').value = button.dataset.userEmail || '';
                    const tierSelect = document.getElementById('member_tier_manual');
                    if (tierSelect) {
                        const memberTier = (button.dataset.userTier || 'bronze').toLowerCase();
                        tierSelect.value = ['bronze', 'silver', 'gold'].includes(memberTier) ? memberTier : 'bronze';
                        tierSelect.disabled = true;
                    }
                    syncManualOrderRowPrices();
                    document.getElementById('cari_akun_input').value = button.dataset.userName;
                    resultsWrap.innerHTML = '';
                    resultsWrap.style.display = 'none';
                });
            });
        } catch (error) {
            resultsWrap.innerHTML = '<div class="list-group-item text-danger">' + (error.message || 'Gagal mencari akun') + '</div>';
            resultsWrap.style.display = 'block';
        }
    }

    function handleRegisteredUserSearch() {
        const input = document.getElementById('cari_akun_input');
        const resultsWrap = document.getElementById('searchUserResults');
        if (!input || !resultsWrap) return;

        const query = input.value.trim();
        const mode = document.querySelector('input[name="mode"]:checked')?.value || 'manual';

        const selectedUserId = document.getElementById('selected_user_id');
        if (mode === 'akun_terdaftar' && selectedUserId && selectedUserId.value) {
            clearSelectedRegisteredUser(true);
        }

        const role = getRegisteredUserRole();

        if (query === '') {
            clearTimeout(handleRegisteredUserSearch.timeoutId);
            handleRegisteredUserSearch.timeoutId = setTimeout(() => {
                fetchRegisteredUsers('', role);
            }, 150);
            return;
        }

        clearTimeout(handleRegisteredUserSearch.timeoutId);
        handleRegisteredUserSearch.timeoutId = setTimeout(async () => {
            fetchRegisteredUsers(query, role);
        }, 400);
    }

    document.getElementById('tambahBarisProduk').addEventListener('click', function (event) {
        event.preventDefault();
        addManualOrderRow();
    });

    document.getElementById('metode_pembayaran').addEventListener('change', function () {
        toggleBuktiTransferWrapper();
    });

    document.getElementById('member_tier_manual').addEventListener('change', function () {
        const mode = document.querySelector('input[name="mode"]:checked')?.value || 'manual';
        if (mode === 'akun_terdaftar') {
            return;
        }
        syncManualOrderRowPrices();
        refreshProductDropdownLabels();
    });

    document.querySelectorAll('input[name="mode"]').forEach((radio) => {
        radio.addEventListener('change', function () {
            toggleModePembeli();
        });
    });

    document.getElementById('cari_akun_input').addEventListener('input', handleRegisteredUserSearch);
    document.getElementById('cari_akun_input').addEventListener('focus', function () {
        const mode = document.querySelector('input[name="mode"]:checked')?.value || 'manual';
        if (mode !== 'akun_terdaftar') return;
        const role = getRegisteredUserRole();
        const resultsWrap = document.getElementById('searchUserResults');
        if (!this.value.trim() && resultsWrap) {
            fetchRegisteredUsers('', role);
        }
    });

    document.getElementById('buatPesananManualModal').addEventListener('show.bs.modal', function () {
        loadManualOrderProducts();
        toggleBuktiTransferWrapper();
        const tanggalInput = document.getElementById('tanggal_transaksi');
        if (tanggalInput) {
            const today = getTodayDateString();
            tanggalInput.max = today;
            if (!tanggalInput.value) {
                tanggalInput.value = today;
            }
        }
    });

    document.getElementById('formPesananManual').addEventListener('submit', async function (event) {
        event.preventDefault();

        const submitBtn = document.querySelector('#formPesananManual button[type="submit"]');
        if (submitBtn && submitBtn.dataset.submitting === 'true') {
            return;
        }

        const mode = document.querySelector('input[name="mode"]:checked')?.value || 'manual';
        const selectedUserId = document.getElementById('selected_user_id').value;
        const nama = document.getElementById('nama_pembeli_manual').value.trim();
        const whatsapp = document.getElementById('whatsapp_pembeli_manual').value.trim();
        const email = document.getElementById('email_pembeli_manual').value.trim();
        const tanggalTransaksi = document.getElementById('tanggal_transaksi').value;
        const today = getTodayDateString();

        if (mode === 'akun_terdaftar' && !selectedUserId) {
            showToast('Pilih salah satu akun terdaftar.', 'error');
            return;
        }

        if (mode === 'manual' && !nama) {
            showToast('Nama pembeli wajib diisi.', 'error');
            return;
        }

        if (!tanggalTransaksi) {
            showToast('Tanggal transaksi wajib diisi.', 'error');
            return;
        }

        if (tanggalTransaksi > today) {
            showToast('Tanggal transaksi tidak boleh lebih besar dari hari ini.', 'error');
            return;
        }

        const items = manualOrderState.rows.map((row) => ({
            barang_id: row.barang_id,
            jumlah: row.jumlah,
            harga_satuan: row.harga_satuan,
        }));

        if (items.length === 0 || items.some((item) => !item.barang_id || item.jumlah < 1)) {
            showToast('Pastikan setidaknya ada 1 produk dengan jumlah valid.', 'error');
            return;
        }

        if (submitBtn) {
            submitBtn.dataset.originalText = submitBtn.dataset.originalText || submitBtn.innerHTML;
            submitBtn.dataset.submitting = 'true';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Memproses...';
        }

        let body = null;

        try {
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const form = document.getElementById('formPesananManual');
            const formData = new FormData(form);
            formData.set('mode', mode);
            formData.set('user_id', selectedUserId || '');
            formData.set('member_tier_manual', document.getElementById('member_tier_manual').value || 'bronze');
            formData.set('items_json', JSON.stringify(items));

            if (mode === 'manual') {
                formData.set('nama_pembeli_manual', nama);
                formData.set('whatsapp_pembeli_manual', whatsapp);
                formData.set('email_pembeli_manual', email);
            }

            const response = await fetch('{{ route("admin.pesanan.store-manual") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                },
                body: formData,
            });

            body = await response.json();
            if (response.ok && body.success) {
                showToast(body.message || 'Pesanan manual berhasil dibuat.', 'success');
                const modalEl = document.getElementById('buatPesananManualModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                modal.hide();
                resetManualOrderForm();
                setTimeout(() => location.reload(), 1500);
                return;
            }

            showToast(body.message || 'Gagal membuat pesanan manual.', 'error');
        } catch (error) {
            showToast(error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
        } finally {
            if (submitBtn && (!body || !body.success)) {
                submitBtn.dataset.submitting = 'false';
                submitBtn.disabled = false;
                submitBtn.innerHTML = submitBtn.dataset.originalText || 'Buat Pesanan';
            }
        }
    });

    resetManualOrderForm();

    document.addEventListener('click', function (event) {
        const btn = event.target.closest('.btn-luarjam-icon');
        if (btn) {
            event.stopPropagation();
            const popup = btn.nextElementSibling;
            if (popup && popup.classList.contains('luarjam-popup')) {
                const isOpen = popup.style.display === 'block';
                document.querySelectorAll('.luarjam-popup').forEach((p) => p.style.display = 'none');
                popup.style.display = isOpen ? 'none' : 'block';
            }
            return;
        }
        document.querySelectorAll('.luarjam-popup').forEach((p) => p.style.display = 'none');
    });

    document.addEventListener('click', function (event) {
        const searchWrap = document.getElementById('registeredUserSearchWrap');
        const resultsWrap = document.getElementById('searchUserResults');
        if (!searchWrap || !resultsWrap) return;
        if (!searchWrap.contains(event.target)) {
            resultsWrap.style.display = 'none';
        }
    });

    // ==========================================
    // LOGIKA HAPUS PESANAN (MODAL & AJAX)
    // ==========================================
    let targetHapusId = null;
    let targetHapusNomor = null;

    window.konfirmasiHapusPesanan = function(id, nomorTransaksi) {
        targetHapusId = id;
        targetHapusNomor = nomorTransaksi;
        const nomorEl = document.getElementById('hapusNomorTransaksi');
        if (nomorEl) nomorEl.textContent = nomorTransaksi;
        const modalEl = document.getElementById('hapusPesananModal');
        if (modalEl) {
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }
    };

    window.eksekusiHapusPesanan = function() {
        if (!targetHapusId) return;

        const btn = document.getElementById('btnKonfirmasiHapus');
        const spinner = document.getElementById('btnHapusSpinner');
        const text = document.getElementById('btnHapusText');

        if (btn) btn.disabled = true;
        if (spinner) spinner.classList.remove('d-none');
        if (text) text.textContent = 'Menghapus...';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        fetch('/admin/pesanan/' + targetHapusId, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(async function(res) {
            const data = await res.json().catch(function() { return {}; });
            if (!res.ok) {
                throw new Error(data.message || ('Error ' + res.status));
            }
            return data;
        })
        .then(function(data) {
            if (btn) btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');
            if (text) text.textContent = 'Ya, Hapus';

            const modalEl = document.getElementById('hapusPesananModal');
            if (modalEl) {
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();
            }

            if (data.success) {
                if (typeof showToast === 'function') {
                    showToast(data.message, 'success');
                } else {
                    alert(data.message);
                }

                // Cari baris di tabel dan beri animasi keluar
                const row = document.querySelector('tr[data-pesanan-id="' + targetHapusId + '"]');
                if (row) {
                    row.style.transition = 'all 0.35s ease';
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(20px)';
                    setTimeout(function() {
                        row.remove();

                        // Kurangi angka total pesanan pada badge
                        const totalBox = document.getElementById('js-total-pesanan-box');
                        if (totalBox) {
                            const match = totalBox.textContent.match(/\d+/);
                            if (match) {
                                const newTotal = Math.max(0, parseInt(match[0], 10) - 1);
                                totalBox.innerHTML = '<i class="bi bi-bag"></i> Total: ' + newTotal + ' pesanan';
                            }
                        }
                    }, 350);
                }
            } else {
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Gagal menghapus pesanan.', 'error');
                } else {
                    alert(data.message || 'Gagal menghapus pesanan.');
                }
            }
        })
        .catch(function(err) {
            if (btn) btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');
            if (text) text.textContent = 'Ya, Hapus';
            const msg = 'Gagal menghapus pesanan: ' + (err.message || 'Terjadi kesalahan');
            if (typeof showToast === 'function') {
                showToast(msg, 'error');
            } else {
                alert(msg);
            }
        });
    };

</script>



@endsection