@extends('admin.layouts.app')
@section('title', 'Pesanan Pickup')
@section('content')

<style>
    .pickup-page-heading {
        margin-bottom: 22px;
    }
    .pickup-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 5px;
        color: #268d20;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
    }
    .pickup-page-title {
        color: #18212b;
        font-size: 25px;
        letter-spacing: -.025em;
    }
    .pickup-page-description {
        max-width: 640px;
        color: #687482;
        font-size: 13px;
    }
    .card-soft {
        border-radius: 14px;
        box-shadow: 0 3px 14px rgba(25, 45, 28, 0.055);
        border: none;
        overflow: hidden;
    }
    .btn-green {
        background: #2DB523;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-weight: 600;
    }
    .btn-green:hover {
        background: #259a1f;
        color: #fff;
    }
    .pickup-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 20px;
        background: linear-gradient(100deg, #f8fcf8 0%, #fff 48%);
        border-bottom: 1px solid #eef0f2;
    }
    .pickup-header-ready {
        background: linear-gradient(100deg, #f4fbf5 0%, #fff 48%);
    }
    .pickup-step {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: 12px;
    }
    .pickup-step-icon {
        display: flex;
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        align-items: center;
        justify-content: center;
        color: #218c1c;
        background: #e8f5e9;
        border-radius: 12px;
        font-size: 18px;
    }
    .pickup-step-icon-pending {
        color: #a16207;
        background: #fff6df;
    }
    .pickup-step-icon-ready {
        color: #218c1c;
        background: #e8f5e9;
    }
    .pickup-step-label {
        color: #77818b;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
    }
    .pickup-count {
        padding: 6px 10px;
        color: #218c1c;
        background: #e8f5e9;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }
    .pickup-count-pending {
        color: #946200;
        background: #fff6df;
    }
    .pickup-table {
        width: 100%;
        margin: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    .pickup-table thead th {
        background: #2DB523 !important;
        color: #fff !important;
        font-size: 13px;
        font-weight: 600;
        padding: 13px 16px;
        border: none !important;
        white-space: nowrap;
        text-align: center;
    }
    .pickup-table thead th:first-child {
        border-radius: 6px 0 0 6px;
    }
    .pickup-table thead th:last-child {
        border-radius: 0 6px 6px 0;
    }
    .pickup-table td {
        padding: 14px 16px;
        vertical-align: middle;
        font-size: 13px;
        border-color: #f0f0f0;
    }
    .pickup-table tbody tr:nth-child(even) td {
        background: #fafafa;
    }
    .pickup-table tbody tr:hover td {
        background: #E8F5E9;
    }
    .pickup-transaction {
        color: #1f2937;
        font-weight: 700;
        text-decoration: none;
    }
    .pickup-transaction:hover {
        color: #218c1c;
        text-decoration: underline;
    }
    .pickup-customer-name {
        color: #1f2937;
        font-weight: 600;
    }
    .pickup-customer-phone {
        display: inline-flex;
        align-items: center;
        padding: 3px 8px;
        color: #536273;
        background: #f4f6f8;
        border: 1px solid #e9edf0;
        border-radius: 7px;
        font-size: 12px;
        text-decoration: none;
        transition: background .15s ease, color .15s ease, border-color .15s ease;
    }
    .pickup-customer-phone:hover {
        color: #218c1c;
        background: #f0f8f0;
        border-color: #d7ead8;
    }
    .pickup-date {
        color: #334155;
        font-weight: 600;
        white-space: nowrap;
    }
    .pickup-time {
        margin-top: 3px;
        color: #7a8794;
        font-size: 12px;
        white-space: nowrap;
    }
    .pickup-role {
        display: inline-block;
        padding: 3px 8px;
        color: #39743a;
        background: #e8f5e9;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
    }
    .pickup-action {
        white-space: nowrap;
    }
    .pickup-row-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
    }
    .pickup-detail-button {
        color: #475569;
        background: #fff;
        border: 1px solid #dfe5e9;
        border-radius: 8px;
        font-weight: 600;
        white-space: nowrap;
    }
    .pickup-detail-button:hover {
        color: #218c1c;
        background: #f5faf5;
        border-color: #cfe5d0;
    }
    .pickup-empty {
        padding: 36px 16px;
        color: #64748b;
        text-align: center;
    }
    .pickup-empty-icon {
        display: inline-flex;
        width: 48px;
        height: 48px;
        align-items: center;
        justify-content: center;
        color: #718096;
        background: #f1f5f9;
        border-radius: 14px;
        font-size: 22px;
    }
    @media (max-width: 575.98px) {
        .pickup-page-title {
            font-size: 22px;
        }
        .pickup-card-header {
            align-items: flex-start;
            padding: 16px;
        }
        .pickup-count {
            padding: 5px 8px;
            font-size: 11px;
        }
        .pickup-table td,
        .pickup-table thead th {
            padding: 11px 12px;
        }
    }
</style>

<div class="pickup-page-heading">
    <div>
        <div class="pickup-eyebrow"><i class="bi bi-shop"></i> Operasional pickup</div>
        <h4 class="pickup-page-title fw-bold mb-1">Pesanan Pickup</h4>
        <p class="pickup-page-description mb-0">Kelola pesanan dari persiapan hingga verifikasi pengambilan di toko.</p>
    </div>
</div>

<div class="card card-soft mb-4">
    <div class="pickup-card-header">
        <div class="pickup-step">
            <div class="pickup-step-icon pickup-step-icon-pending"><i class="bi bi-box-seam"></i></div>
            <div class="min-w-0">
                <div class="pickup-step-label">Tahap 1</div>
                <h5 class="mb-1 fw-bold" style="color:#1a1a2e;">Perlu Disiapkan</h5>
                <p class="mb-0 text-muted small">Tandai siap setelah barang pesanan selesai disiapkan.</p>
            </div>
        </div>
        <span class="pickup-count pickup-count-pending">{{ $diproses->count() }} pesanan</span>
    </div>
    <div class="card-body p-0">
        @if($diproses->isEmpty())
            <div class="pickup-empty">
                <span class="pickup-empty-icon"><i class="bi bi-check2-circle"></i></span>
                <p class="fw-semibold text-dark mt-3 mb-1">Tidak ada pesanan yang perlu disiapkan</p>
                <p class="small mb-0">Pesanan pickup baru akan muncul di antrean ini.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="pickup-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">No.</th>
                            <th>Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th style="width:300px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($diproses as $index => $pesanan)
                            @php
                                $namaPelanggan = $pesanan->user->name ?? $pesanan->nama_pembeli_manual ?? '-';
                                $nomorPelanggan = $pesanan->user->whatsapp ?? $pesanan->whatsapp_pembeli_manual ?? null;
                                $rolePelanggan = $pesanan->user?->roles->pluck('name')->first() ?? $pesanan->role_pembeli_manual;
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="pickup-transaction">{{ $pesanan->nomor_transaksi }}</div>
                                    <div class="small text-muted">Pickup</div>
                                </td>
                                <td>
                                    <div class="pickup-customer-name">{{ $namaPelanggan }}</div>
                                    <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                                        @if($rolePelanggan)
                                            <span class="pickup-role">{{ ucfirst($rolePelanggan) }}</span>
                                        @endif
                                        @if($nomorPelanggan)
                                            <a class="pickup-customer-phone" href="tel:{{ preg_replace('/\D+/', '', $nomorPelanggan) }}">
                                                <i class="bi bi-telephone me-1"></i>{{ format_phone_local($nomorPelanggan) }}
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="pickup-date">{{ $pesanan->created_at->locale('id')->isoFormat('D MMM YYYY') }}</div>
                                    <div class="pickup-time"><i class="bi bi-clock me-1"></i>{{ $pesanan->created_at->format('H:i') }} WIB</div>
                                </td>
                                <td>
                                    <div class="pickup-row-actions">
                                        <a class="btn btn-sm pickup-detail-button" href="{{ route('admin.pesanan.show', $pesanan->id) }}?from=pickup" aria-label="Lihat detail pesanan {{ $pesanan->nomor_transaksi }}">
                                            <i class="bi bi-eye me-1"></i>Detail
                                        </a>
                                        <form action="{{ route('admin.pesanan.siap-diambil', $pesanan->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-green pickup-action">
                                                <i class="bi bi-check2-circle me-1"></i> Tandai siap diambil
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="card card-soft mb-4">
    <div class="pickup-card-header pickup-header-ready">
        <div class="pickup-step">
            <div class="pickup-step-icon pickup-step-icon-ready"><i class="bi bi-bag-check"></i></div>
            <div class="min-w-0">
                <div class="pickup-step-label">Tahap 2</div>
                <h5 class="mb-1 fw-bold" style="color:#1a1a2e;">Siap Diambil</h5>
                <p class="mb-0 text-muted small">Cocokkan kode pelanggan untuk menyelesaikan pengambilan.</p>
            </div>
        </div>
        <span class="pickup-count">{{ $siapDiambil->count() }} pesanan</span>
    </div>
    <div class="card-body p-0">
        @if($siapDiambil->isEmpty())
            <div class="pickup-empty">
                <span class="pickup-empty-icon"><i class="bi bi-hourglass-split"></i></span>
                <p class="fw-semibold text-dark mt-3 mb-1">Belum ada pesanan yang menunggu diambil</p>
                <p class="small mb-0">Pesanan akan pindah ke antrean ini setelah ditandai siap.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="pickup-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">No.</th>
                            <th>Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th style="width:300px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($siapDiambil as $index => $pesanan)
                            @php
                                $namaPelanggan = $pesanan->user->name ?? $pesanan->nama_pembeli_manual ?? '-';
                                $nomorPelanggan = $pesanan->user->whatsapp ?? $pesanan->whatsapp_pembeli_manual ?? null;
                                $rolePelanggan = $pesanan->user?->roles->pluck('name')->first() ?? $pesanan->role_pembeli_manual;
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="pickup-transaction">{{ $pesanan->nomor_transaksi }}</div>
                                    <div class="small text-muted">Pickup</div>
                                </td>
                                <td>
                                    <div class="pickup-customer-name">{{ $namaPelanggan }}</div>
                                    <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                                        @if($rolePelanggan)
                                            <span class="pickup-role">{{ ucfirst($rolePelanggan) }}</span>
                                        @endif
                                        @if($nomorPelanggan)
                                            <a class="pickup-customer-phone" href="tel:{{ preg_replace('/\D+/', '', $nomorPelanggan) }}">
                                                <i class="bi bi-telephone me-1"></i>{{ format_phone_local($nomorPelanggan) }}
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="pickup-date">{{ $pesanan->created_at->locale('id')->isoFormat('D MMM YYYY') }}</div>
                                    <div class="pickup-time"><i class="bi bi-clock me-1"></i>{{ $pesanan->created_at->format('H:i') }} WIB</div>
                                </td>
                                <td>
                                    <div class="pickup-row-actions">
                                        <a class="btn btn-sm pickup-detail-button" href="{{ route('admin.pesanan.show', $pesanan->id) }}?from=pickup" aria-label="Lihat detail pesanan {{ $pesanan->nomor_transaksi }}">
                                            <i class="bi bi-eye me-1"></i>Detail
                                        </a>
                                        <button type="button" class="btn btn-sm btn-green pickup-action" data-bs-toggle="modal" data-bs-target="#verifyPickupModal{{ $pesanan->id }}">
                                            <i class="bi bi-shield-check me-1"></i> Verifikasi pengambilan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@foreach($siapDiambil as $pesanan)
    <div class="modal fade" id="verifyPickupModal{{ $pesanan->id }}" tabindex="-1" aria-labelledby="verifyPickupModalLabel{{ $pesanan->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('admin.pesanan.verifikasi-pengambilan', $pesanan->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="verifyPickupModalLabel{{ $pesanan->id }}">Verifikasi Pengambilan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted mb-3">
                            Pesanan <strong>{{ $pesanan->nomor_transaksi }}</strong> atas nama
                            <strong>{{ $pesanan->user?->name ?? $pesanan->nama_pembeli_manual ?? 'pelanggan' }}</strong>.
                            Masukkan kode 6 digit yang diberikan pelanggan untuk menyelesaikan pengambilan.
                        </p>
                        <label for="pickupCode{{ $pesanan->id }}" class="form-label fw-semibold">Kode pengambilan</label>
                        <input type="text" id="pickupCode{{ $pesanan->id }}" name="kode" class="form-control form-control-lg text-center" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="000000" required>
                        @if(session('open_verify_modal') == $pesanan->id)
                            <div class="alert alert-danger mt-3 mb-0">
                                {{ session('error') }}
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-green">Konfirmasi pengambilan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

@if(session('open_verify_modal'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalId = 'verifyPickupModal' + {{ session('open_verify_modal') }};
            const modal = document.getElementById(modalId);
            if (modal) {
                const bootstrapModal = new bootstrap.Modal(modal);
                bootstrapModal.show();
            }
        });
    </script>
@endif

@endsection
