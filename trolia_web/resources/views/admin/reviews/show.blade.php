@extends('admin.layouts.app')
@section('title', 'Detail Ulasan Produk')
@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3">Detail Ulasan</h1>
            <p class="text-muted mb-0">Lihat informasi lengkap review produk dan media yang dilampirkan.</p>
        </div>
        <a href="{{ route('admin.reviews.index') }}" style="padding:8px 18px;border-radius:8px;background:#2DB523;color:#fff;font-size:13px;font-weight:600;text-decoration:none;">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
    <div class="card">
        <div class="card-header">
            Ulasan #{{ $review->id }}
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-6">
                    <p class="mb-2"><strong>Produk</strong> : {{ $review->barang->nama }}</p>
                    <p class="mb-2"><strong>User</strong> : {{ $review->user->name }}</p>
                    <p class="mb-2">
                        <strong>Rating</strong> :
                        @for ($i = 0; $i < $review->rating; $i++)
                            <span class="text-warning">★</span>
                        @endfor
                        {{ $review->rating }}/5
                    </p>
                    <p class="mb-2"><strong>Tanggal</strong> : {{ $review->created_at->format('d M Y H:i') }}</p>
                    <p class="mb-2"><strong>Komentar</strong> : {{ $review->komentar }}</p>
                </div>
                <div class="col-lg-6">
                    <h5 class="mb-3">Media Ulasan</h5>
                    @if ($review->fotos->count() > 0)
                        <div class="row g-3">
                            @foreach ($review->fotos as $foto)
                                @php
                                    $ext = strtolower(pathinfo($foto->foto_path, PATHINFO_EXTENSION));
                                    $videoExts = ['mp4', 'mov', 'webm', 'ogg', 'avi', 'mkv'];
                                    $isVideo = in_array($ext, $videoExts);
                                    $fileUrl = asset('storage/' . $foto->foto_path);
                                @endphp
                                <div class="col-6">
                                    <div class="border rounded p-2 h-100" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#mediaModal{{ $foto->id }}">
                                        @if ($isVideo)
                                            <div class="position-relative">
                                                <video src="{{ $fileUrl }}" class="rounded" style="max-height: 160px; width: 100%; object-fit: cover;" muted></video>
                                                <div class="position-absolute top-50 start-50 translate-middle">
                                                    <span style="font-size: 2rem; color: white; text-shadow: 0 0 6px rgba(0,0,0,0.7);">▶</span>
                                                </div>
                                            </div>
                                        @else
                                            <img src="{{ $fileUrl }}" alt="Foto ulasan" class="img-fluid rounded" style="max-height: 160px; width: 100%; object-fit: cover;">
                                        @endif
                                    </div>
                                </div>

                                <div class="modal fade" id="mediaModal{{ $foto->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content" style="background-color: #1a1a1a; border: 2px solid #16a34a;">
                                            <div class="modal-header border-0">
                                                <button type="button" class="btn-close-custom" data-bs-dismiss="modal" aria-label="Close" style="background-color: #16a34a; color: #ffffff; border: none; border-radius: 50%; width: 36px; height: 36px; font-size: 20px; line-height: 1; display: flex; align-items: center; justify-content: center;">&times;</button>
                                            </div>
                                            <div class="modal-body text-center pt-0">
                                                @if ($isVideo)
                                                    <video src="{{ $fileUrl }}" class="img-fluid rounded" style="max-height: 80vh;" controls autoplay></video>
                                                @else
                                                    <img src="{{ $fileUrl }}" alt="Foto ulasan" class="img-fluid rounded" style="max-height: 80vh;">
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-muted">Tidak ada media yang dilampirkan pada ulasan ini.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
