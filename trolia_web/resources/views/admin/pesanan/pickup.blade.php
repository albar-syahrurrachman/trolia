@extends('admin.layouts.app')
@section('title', 'Verifikasi Pickup')
@section('content')

<style>
    .status-badge {
        border-radius: 20px;
        padding: 5px 12px;
        font-size: 11.5px;
        font-weight: 700;
        display: inline-block;
    }
    .card-soft {
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.07);
        border: none;
    }
    .btn-green {
        background: #2DB523;
        color: #fff;
        border: none;
    }
    .btn-green:hover {
        background: #259a1f;
        color: #fff;
    }
    .table-soft thead th {
        background: #2DB523 !important;
        color: #fff !important;
        font-size: 13px;
        font-weight: 600;
        padding: 12px 14px;
        border: none !important;
    }
    .table-soft td {
        padding: 12px 14px;
        vertical-align: middle;
        font-size: 13px;
        border-color: #f0f0f0;
    }
    .table-soft tbody tr:nth-child(even) td {
        background: #fafafa;
    }
    .table-soft tbody tr:hover td {
        background: #E8F5E9;
    }
</style>

<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Verifikasi Pickup</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola pesanan pickup yang menunggu penandaan siap diambil dan verifikasi pengambilan.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card card-soft">
            <div class="card-header" style="background:#fff;border-bottom:1px solid #f0f0f0;">
                <h5 class="mb-0 fw-bold" style="color:#1a1a2e;"><i class="bi bi-clock-history me-2"></i> Menunggu Siap Diambil</h5>
            </div>
            <div class="card-body p-0">
                @if($diproses->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bag-check" style="font-size:2rem;"></i>
                        <p class="mt-2 mb-0">Tidak ada pesanan pickup yang sedang diproses.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-soft mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nomor Transaksi</th>
                                    <th>Pelanggan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($diproses as $index => $pesanan)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td><strong>{{ $pesanan->nomor_transaksi }}</strong></td>
                                        <td>
                                            {{ $pesanan->user->name ?? '-' }}
                                            @if($pesanan->user && $pesanan->user->roles->pluck('name')->first() === 'pelanggan')
                                                <div><span class="status-badge" style="background:#E8F5E9;color:#2DB523;">Pelanggan</span></div>
                                            @endif
                                        </td>
                                        <td>
                                            <form action="{{ route('admin.pesanan.siap-diambil', $pesanan->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-green">
                                                    <i class="bi bi-check2-circle me-1"></i> Tandai Siap Diambil
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-soft">
            <div class="card-header" style="background:#fff;border-bottom:1px solid #f0f0f0;">
                <h5 class="mb-0 fw-bold" style="color:#1a1a2e;"><i class="bi bi-box-seam me-2"></i> Siap Diambil</h5>
            </div>
            <div class="card-body p-0">
                @if($siapDiambil->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-box-seam" style="font-size:2rem;"></i>
                        <p class="mt-2 mb-0">Belum ada pesanan pickup yang siap diambil.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-soft mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nomor Transaksi</th>
                                    <th>Pelanggan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($siapDiambil as $index => $pesanan)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td><strong>{{ $pesanan->nomor_transaksi }}</strong></td>
                                        <td>
                                            {{ $pesanan->user->name ?? '-' }}
                                            @if($pesanan->user && $pesanan->user->roles->pluck('name')->first() === 'pelanggan')
                                                <div><span class="status-badge" style="background:#E3F2FD;color:#1976D2;">Pelanggan</span></div>
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-green" data-bs-toggle="modal" data-bs-target="#verifyPickupModal{{ $pesanan->id }}">
                                                <i class="bi bi-key me-1"></i> Verifikasi Pengambilan
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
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
                        <p class="text-muted mb-3">Masukkan 6 digit kode pengambilan yang diberikan pelanggan untuk mengonfirmasi pengambilan.</p>
                        <input type="text" name="kode" class="form-control form-control-lg text-center" maxlength="6" inputmode="numeric" pattern="[0-9]*" placeholder="000000" required>
                        @if(session('open_verify_modal') == $pesanan->id)
                            <div class="alert alert-danger mt-3 mb-0">
                                {{ session('error') }}
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-green">Konfirmasi</button>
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
