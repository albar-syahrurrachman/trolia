<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\UlasanBarang;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    // Dashboard - Review Statistics
    public function dashboard()
    {
        $stats = [
            'total_reviews' => UlasanBarang::count(),
            'avg_rating' => UlasanBarang::avg('rating'),
            'rating_distribution' => [
                '5' => UlasanBarang::where('rating', 5)->count(),
                '4' => UlasanBarang::where('rating', 4)->count(),
                '3' => UlasanBarang::where('rating', 3)->count(),
                '2' => UlasanBarang::where('rating', 2)->count(),
                '1' => UlasanBarang::where('rating', 1)->count(),
            ],
        ];

        return view('admin.reviews.dashboard', compact('stats'));
    }

    // List all reviews
    public function index(Request $request)
    {
        $query = UlasanBarang::with(['user', 'barang', 'fotos'])
            ->where('is_deleted', false);

        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        if ($request->filled('barang_id')) {
            $query->where('barang_id', $request->barang_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $sort = $request->input('sort', 'newest');
        $query->getQuery()->orders = null;

        if ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } elseif ($sort === 'highest_rating') {
            $query->orderByDesc('rating');
        } elseif ($sort === 'lowest_rating') {
            $query->orderBy('rating', 'asc');
        } else {
            $query->orderByDesc('created_at');
        }

        $reviews = $query->paginate(15);
        $products = Barang::all();

        $allReviewsQuery = UlasanBarang::where('is_deleted', false);
        $stats = [
            'total_reviews' => $allReviewsQuery->count(),
            'avg_rating' => round($allReviewsQuery->avg('rating') ?? 0, 2),
            'rating_distribution' => [
                '5' => $allReviewsQuery->where('rating', 5)->count(),
                '4' => $allReviewsQuery->where('rating', 4)->count(),
                '3' => $allReviewsQuery->where('rating', 3)->count(),
                '2' => $allReviewsQuery->where('rating', 2)->count(),
                '1' => $allReviewsQuery->where('rating', 1)->count(),
            ],
        ];

        return view('admin.reviews.index', compact('reviews', 'products', 'stats'));
    }

    // View review detail
    public function show($id)
    {
        $review = UlasanBarang::with(['user', 'barang', 'fotos'])->findOrFail($id);
        return view('admin.reviews.show', compact('review'));
    }

    // Delete review
    public function destroy($id)
    {
        $review = UlasanBarang::findOrFail($id);
        $review->update(['is_deleted' => true]);

        return redirect()->back()->with('success', 'Review berhasil dihapus');
    }

    // Restore deleted review
    public function restore($id)
    {
        $review = UlasanBarang::findOrFail($id);
        $review->update(['is_deleted' => false]);

        return redirect()->back()->with('success', 'Review berhasil di-restore');
    }
}
