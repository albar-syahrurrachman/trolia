@extends('admin.layouts.app')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1">Dashboard Ulasan</h1>
            <p class="text-muted mb-0">Statistik ringkas review produk.</p>
        </div>
        <a href="{{ route('admin.reviews.index') }}" class="btn btn-secondary">Lihat semua ulasan</a>
    </div>

    <div class="row g-3">
        <div class="col-md-3">
            <div class="card p-3">
                <small class="text-muted">Total Ulasan</small>
                <h3 class="mt-2 mb-0">{{ $stats['total_reviews'] }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3">
                <small class="text-muted">Rating Rata-rata</small>
                <h3 class="mt-2 mb-0">{{ round($stats['avg_rating'] ?? 0, 2) }}/5</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3">
                <small class="text-muted">Rating 5★</small>
                <h3 class="mt-2 mb-0">{{ $stats['rating_distribution']['5'] }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3">
                <small class="text-muted">Rating 1★</small>
                <h3 class="mt-2 mb-0">{{ $stats['rating_distribution']['1'] }}</h3>
            </div>
        </div>
    </div>
</div>
@endsection
