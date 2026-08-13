<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\UlasanBarang;
use App\Models\UlasanBarangFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UlasanBarangController extends Controller
{
    /**
     * GET /api/pesanan/{id}/items-for-review
     */
    public function itemsForReview(Request $request, $pesananId)
    {
        $user = $request->user();

        $pesanan = Pesanan::with('detailPesanan.barang')->findOrFail($pesananId);

        if ($pesanan->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($pesanan->status !== 'selesai') {
            return response()->json([
                'message' => 'Pesanan belum selesai, belum bisa diulas.',
            ], 422);
        }

        $existingUlasan = UlasanBarang::where('pesanan_id', $pesanan->id)
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('barang_id');

        $items = $pesanan->detailPesanan->map(function ($detail) use ($existingUlasan) {
            $ulasan = $existingUlasan->get($detail->barang_id);
            return [
                'barang_id' => $detail->barang_id,
                'nama' => $detail->barang?->nama,
                'foto' => $detail->barang?->foto,
                'jumlah' => $detail->jumlah,
                'sudah_diulas' => $ulasan !== null,
                'rating' => $ulasan?->rating,
                'komentar' => $ulasan?->komentar,
            ];
        });

        return response()->json([
            'pesanan_id' => $pesanan->id,
            'items' => $items,
        ]);
    }

    /**
     * POST /api/reviews/submit
     */
    public function store(Request $request)
    {
        return $this->submitReview($request);
    }

    public function submitReview(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'barang_id' => ['required', 'integer', 'exists:barangs,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'pesanan_id' => ['required', 'integer', 'exists:pesanans,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['required', 'string', 'min:10', 'max:1000'],
            'media' => ['nullable', 'array', 'max:5'],
            'media.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,quicktime', 'max:102400'],
        ]);

        $pesanan = Pesanan::findOrFail($validated['pesanan_id']);

        if ($pesanan->user_id !== $user->id || (int) $validated['user_id'] !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($pesanan->status !== 'selesai') {
            return response()->json([
                'message' => 'Pesanan belum selesai, belum bisa diulas.',
            ], 422);
        }

        $sudahAda = UlasanBarang::where('pesanan_id', $validated['pesanan_id'])
            ->where('barang_id', $validated['barang_id'])
            ->exists();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Barang ini sudah diulas untuk pesanan tersebut.',
            ], 422);
        }

        $totalFileSize = 0;
        foreach ((array) ($request->file('media') ?? []) as $file) {
            $totalFileSize += $file->getSize();
        }

        if ($totalFileSize > 50 * 1024 * 1024) {
            return response()->json([
                'message' => 'Total ukuran file media melebihi batas 50 MB.',
            ], 422);
        }

        DB::beginTransaction();

        try {
            $ulasan = UlasanBarang::create([
                'barang_id' => $validated['barang_id'],
                'user_id' => $user->id,
                'pesanan_id' => $validated['pesanan_id'],
                'rating' => $validated['rating'],
                'komentar' => $validated['komentar'],
            ]);

            $fotos = [];
            foreach ((array) ($request->file('media') ?? []) as $index => $file) {
                $extension = $file->getClientOriginalExtension() ?: 'jpg';
                $mimeType = $file->getMimeType() ?? '';
                $mediaType = str_starts_with($mimeType, 'video/') ? 'video' : 'image';
                $filename = uniqid('review_', true) . '.' . $extension;
                $destination = 'ulasan_fotos/' . $validated['barang_id'];
                $path = $destination . '/' . $filename;

                if ($mediaType === 'image') {
                    $tempPath = $this->compressImageFile($file, $extension);
                    Storage::disk('public')->put($path, file_get_contents($tempPath));
                    @unlink($tempPath);
                } else {
                    Storage::disk('public')->put($path, file_get_contents($file->getRealPath()));
                }

                $record = UlasanBarangFoto::create([
                    'ulasan_barang_id' => $ulasan->id,
                    'foto_path' => $path,
                    'file_size' => Storage::disk('public')->size($path),
                    'original_filename' => $file->getClientOriginalName(),
                ]);

                $fotos[] = [
                    'id' => $record->id,
                    'foto_path' => $record->foto_path,
                    'original_filename' => $record->original_filename,
                    'media_type' => $mediaType,
                ];
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ulasan berhasil ditambahkan',
                'data' => [
                    'id' => $ulasan->id,
                    'barang_id' => $ulasan->barang_id,
                    'user_id' => $ulasan->user_id,
                    'rating' => $ulasan->rating,
                    'komentar' => $ulasan->komentar,
                    'fotos' => $fotos,
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan ulasan: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function compressImageFile($uploadedFile, $extension)
    {
        $tempPath = storage_path('app/' . Str::uuid() . '.' . $extension);
        $sourcePath = $uploadedFile->getRealPath();

        if (function_exists('imagecreatefromjpeg') && function_exists('imagecreatefrompng') && function_exists('imagecreatefromwebp')) {
            $image = null;
            if ($extension === 'jpg' || $extension === 'jpeg') {
                $image = imagecreatefromjpeg($sourcePath);
            } elseif ($extension === 'png') {
                $image = imagecreatefrompng($sourcePath);
            } elseif ($extension === 'webp') {
                $image = imagecreatefromwebp($sourcePath);
            }

            if ($image !== false && $image !== null) {
                $width = imagesx($image);
                $height = imagesy($image);
                $maxDimension = 1280;
                if ($width > $maxDimension || $height > $maxDimension) {
                    $scale = min($maxDimension / $width, $maxDimension / $height);
                    $newWidth = (int) round($width * $scale);
                    $newHeight = (int) round($height * $scale);
                    $resized = imagecreatetruecolor($newWidth, $newHeight);
                    imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    $image = $resized;
                }

                if ($extension === 'jpg' || $extension === 'jpeg') {
                    imagejpeg($image, $tempPath, 80);
                } elseif ($extension === 'png') {
                    imagepng($image, $tempPath, 8);
                } elseif ($extension === 'webp') {
                    imagewebp($image, $tempPath, 80);
                }

                imagedestroy($image);
                return $tempPath;
            }
        }

        copy($sourcePath, $tempPath);
        return $tempPath;
    }

    public function getReviewsForProductDetail(Request $request, $barangId)
    {
        $fiveStarReviews = UlasanBarang::with(['user', 'fotos'])
            ->where('barang_id', $barangId)
            ->where('rating', 5)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $fiveStarCount = $fiveStarReviews->count();

        if ($fiveStarCount >= 5) {
            $reviews = $fiveStarReviews;
        } else {
            $latestReviews = UlasanBarang::with(['user', 'fotos'])
                ->where('barang_id', $barangId)
                ->whereNotIn('id', $fiveStarReviews->pluck('id')->all())
                ->orderByDesc('created_at')
                ->limit(5 - $fiveStarCount)
                ->get();

            $reviews = $fiveStarReviews->merge($latestReviews);
        }

        $formatted = $reviews->take(5)->map(function ($review) {
            return [
                'id' => $review->id,
                'barang_id' => $review->barang_id,
                'user_id' => $review->user_id,
                'rating' => $review->rating,
                'komentar' => $review->komentar,
                'created_at' => $review->created_at,
                'user' => [
                    'id' => $review->user->id,
                    'name' => $review->user->name,
                    'photo' => $review->user->foto_profil ? asset('storage/' . $review->user->foto_profil) : null,
                ],
                'fotos' => $review->fotos->map(function ($foto) {
                    $extension = strtolower(pathinfo($foto->foto_path, PATHINFO_EXTENSION));
                    $mediaType = in_array($extension, ['mp4', 'mov', 'quicktime']) ? 'video' : 'image';
                    return [
                        'foto_path' => $foto->foto_path,
                        'media_type' => $mediaType,
                    ];
                })->values(),
            ];
        })->values();

        $counts = [
            'media' => UlasanBarang::where('barang_id', $barangId)->whereHas('fotos')->count(),
            'stars' => [
                '5' => UlasanBarang::where('barang_id', $barangId)->where('rating', 5)->count(),
                '4' => UlasanBarang::where('barang_id', $barangId)->where('rating', 4)->count(),
                '3' => UlasanBarang::where('barang_id', $barangId)->where('rating', 3)->count(),
                '2' => UlasanBarang::where('barang_id', $barangId)->where('rating', 2)->count(),
                '1' => UlasanBarang::where('barang_id', $barangId)->where('rating', 1)->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $formatted,
            'total' => $formatted->count(),
            'counts' => $counts,
        ], 200);
    }

    public function getAllReviewsForProduct(Request $request, $barangId)
    {
        $query = UlasanBarang::with(['user', 'fotos'])
            ->where('barang_id', $barangId);

        if ($request->query('with_media') === '1') {
            $query->whereHas('fotos');
        }

        if ($request->filled('rating')) {
            $rating = (int) $request->query('rating');
            if ($rating >= 1 && $rating <= 5) {
                $query->where('rating', $rating);
            }
        }

        $sortBy = $request->query('sort_by', 'latest');
        switch ($sortBy) {
            case 'oldest':
                $query->oldest('created_at');
                break;
            case 'rating_high':
                $query->orderByDesc('rating')->orderByDesc('created_at');
                break;
            case 'rating_low':
                $query->orderBy('rating')->orderByDesc('created_at');
                break;
            case 'latest':
            default:
                $query->latest('created_at');
                break;
        }

        $perPage = (int) ($request->query('per_page', 10));
        $page = (int) ($request->query('page', 1));

        $reviews = $query->paginate($perPage, ['*'], 'page', $page);

        $data = $reviews->getCollection()->map(function ($review) {
            return [
                'id' => $review->id,
                'barang_id' => $review->barang_id,
                'user_id' => $review->user_id,
                'rating' => $review->rating,
                'komentar' => $review->komentar,
                'created_at' => $review->created_at,
                'user' => [
                    'id' => $review->user->id,
                    'name' => $review->user->name,
                    'photo' => $review->user->foto_profil ? asset('storage/' . $review->user->foto_profil) : null,
                ],
                'fotos' => $review->fotos->map(function ($foto) {
                    $extension = strtolower(pathinfo($foto->foto_path, PATHINFO_EXTENSION));
                    $mediaType = in_array($extension, ['mp4', 'mov', 'quicktime']) ? 'video' : 'image';
                    return [
                        'foto_path' => $foto->foto_path,
                        'media_type' => $mediaType,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'page' => $reviews->currentPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
                'total_pages' => $reviews->lastPage(),
            ],
        ], 200);
    }
}
