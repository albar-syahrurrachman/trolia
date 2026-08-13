@extends('admin.layouts.app')

@section('title', 'Manajemen Ulasan Produk')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1">Manajemen Ulasan Produk</h1>
            <p class="text-muted mb-0">Kelola ulasan, filter berdasarkan rating atau produk, dan lihat detail setiap ulasan.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-title">Total Ulasan</h6>
                    <h3 class="text-primary mb-0">{{ $stats['total_reviews'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-title">Rating Rata-rata</h6>
                    <h3 class="mb-0" style="color: var(--trolia-primary);">{{ $stats['avg_rating'] }}/5</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-title">Rating 5★</h6>
                    <h3 class="mb-0" style="color: var(--trolia-primary);">{{ $stats['rating_distribution']['5'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-title">Rating 1★</h6>
                    <h3 class="mb-0" style="color: var(--trolia-primary);">{{ $stats['rating_distribution']['1'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Filter Rating</label>
                    <select name="rating" class="form-select">
                        <option value="">Semua Rating</option>
                        <option value="5" {{ request('rating') == 5 ? 'selected' : '' }}>⭐ 5 Bintang</option>
                        <option value="4" {{ request('rating') == 4 ? 'selected' : '' }}>⭐ 4 Bintang</option>
                        <option value="3" {{ request('rating') == 3 ? 'selected' : '' }}>⭐ 3 Bintang</option>
                        <option value="2" {{ request('rating') == 2 ? 'selected' : '' }}>⭐ 2 Bintang</option>
                        <option value="1" {{ request('rating') == 1 ? 'selected' : '' }}>⭐ 1 Bintang</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Filter Produk</label>
                    <select name="barang_id" class="form-select">
                        <option value="">Semua Produk</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" {{ request('barang_id') == $product->id ? 'selected' : '' }}>
                                {{ $product->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Urutkan</label>
                    <select name="sort" class="form-select">
                        <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Terlama</option>
                        <option value="highest_rating" {{ request('sort') == 'highest_rating' ? 'selected' : '' }}>Rating Tertinggi</option>
                        <option value="lowest_rating" {{ request('sort') == 'lowest_rating' ? 'selected' : '' }}>Rating Terendah</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-trolia w-100">Filter</button>
                    <a href="{{ route('admin.reviews.index') }}" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead style="background-color: var(--trolia-primary);">
                    <tr>
                        <th style="width: 50px; background-color: var(--trolia-primary); color: white; font-weight: 600;">No</th>
                        <th style="background-color: var(--trolia-primary); color: white; font-weight: 600;">Produk</th>
                        <th style="background-color: var(--trolia-primary); color: white; font-weight: 600;">User</th>
                        <th style="width: 80px; background-color: var(--trolia-primary); color: white; font-weight: 600;">Rating</th>
                        <th style="background-color: var(--trolia-primary); color: white; font-weight: 600;">Komentar</th>
                        <th style="width: 80px; background-color: var(--trolia-primary); color: white; font-weight: 600;">Media</th>
                        <th style="background-color: var(--trolia-primary); color: white; font-weight: 600;">Tanggal</th>
                        <th style="width: 100px; background-color: var(--trolia-primary); color: white; font-weight: 600;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $key => $review)
                        <tr>
                            <td>{{ $key + 1 }}</td>
                            <td><strong>{{ $review->barang->nama }}</strong></td>
                            <td>{{ $review->user->name }}</td>
                            <td>
                                @for ($i = 0; $i < $review->rating; $i++)
                                    <span class="text-warning">⭐</span>
                                @endfor
                            </td>
                            <td>
                                <small title="{{ $review->komentar }}">{{ \Illuminate\Support\Str::limit($review->komentar, 30) }}</small>
                            </td>
                            <td>
                                @if ($review->fotos->count() > 0)
                                    <span class="badge bg-trolia-primary">{{ $review->fotos->count() }} file</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>{{ $review->created_at->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('admin.reviews.show', $review->id) }}" class="btn btn-sm btn-icon" title="Lihat">
                                    <i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 18px;"></i>
                                </a>
                                <form action="{{ route('admin.reviews.destroy', $review->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-icon" title="Hapus" onclick="return confirm('Yakin hapus review ini?')">
                                        <i class="bi bi-trash" style="color: #dc3545; font-size: 18px;"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada ulasan</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-end">
        {{ $reviews->appends(request()->query())->links() }}
    </div>
</div>
@endsection
