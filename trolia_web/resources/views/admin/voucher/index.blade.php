@extends('admin.layouts.app')

@section('title', 'Voucher')

@section('content')
<style>
    .voucher-table { border-collapse: collapse; width: 100%; }
    .voucher-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .voucher-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .voucher-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .voucher-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .voucher-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .voucher-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .btn-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFFBE6; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #f59e0b; text-decoration: none;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-edit:hover { background: #f59e0b; color: #fff; }
    .btn-hapus {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF0F0; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #e53935; cursor: pointer;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-hapus:hover { background: #e53935; color: #fff; }
    .btn-tambah {
        padding: 9px 20px; border-radius: 8px;
        background: #2DB523; color: #fff;
        font-size: 13px; font-weight: 600;
        text-decoration: none; border: none;
        display: inline-flex; align-items: center; gap: 6px;
        transition: background 0.15s;
    }
    .btn-tambah:hover { background: #259b1e; color: #fff; }
</style>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Voucher</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola semua voucher dan kode diskon.</p>
    </div>
    <a href="{{ route('admin.voucher.create') }}" class="btn-tambah">
        <i class="bi bi-plus-lg"></i> Tambah Voucher
    </a>
</div>

<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($vouchers->isEmpty())
        <div class="card-body">
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <i class="bi bi-ticket-perforated" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Belum ada voucher terdaftar.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="voucher-table">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Status</th>
                        <th>Jenis</th>
                        <th>Nilai</th>
                        <th>Periode</th>
                        <th style="width:90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vouchers as $index => $voucher)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><strong>{{ $voucher->kode }}</strong></td>
                            <td>{{ $voucher->nama }}</td>
                            <td>
                                @if($voucher->is_aktif)
                                    <span style="background:#E8F5E9;color:#2DB523;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;display:inline-block;">
                                        Aktif
                                    </span>
                                @else
                                    <span style="background:#f0f0f0;color:#888;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;display:inline-block;">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $badgeColor = 'background:#E8F5E9;color:#2DB523;';
                                    if ($voucher->jenis === 'total_produk') {
                                        $badgeColor = 'background:#EFF6FF;color:#2563EB;';
                                    } elseif ($voucher->jenis === 'ongkir') {
                                        $badgeColor = 'background:#FEF3C7;color:#D97706;';
                                    }
                                @endphp
                                <span style="{{ $badgeColor }}border-radius:20px;padding:5px 12px;font-size:12px;font-weight:600;display:inline-block;">
                                    {{ $voucher->jenis === 'produk_tertentu' ? 'Produk Tertentu' : ($voucher->jenis === 'total_produk' ? 'Total Produk' : 'Ongkir') }}
                                </span>
                            </td>
                            <td>
                                @if($voucher->tipe_nilai === 'persen')
                                    {{ round($voucher->nilai, 2) }}%
                                @else
                                    Rp {{ number_format($voucher->nilai, 0, ',', '.') }}
                                @endif
                            </td>
                            <td>
                                @if($voucher->tanggal_mulai || $voucher->tanggal_berakhir)
                                    {{ $voucher->tanggal_mulai?->format('d M Y') ?? '...'}} - {{ $voucher->tanggal_berakhir?->format('d M Y') ?? 'Tanpa Batas' }}
                                @else
                                    Tanpa Batas
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <a href="{{ route('admin.voucher.edit', $voucher->id) }}" class="btn-edit" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.voucher.destroy', $voucher->id) }}" method="POST" style="display:inline;margin:0;padding:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-hapus" title="Hapus" onclick="return confirm('Yakin ingin menghapus voucher ini?')">
                                            <i class="bi bi-trash"></i>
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
@endsection