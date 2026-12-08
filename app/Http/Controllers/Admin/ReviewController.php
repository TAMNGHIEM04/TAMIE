<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = DB::table('reviews')
            ->join('products', 'products.id', '=', 'reviews.product_id')
            ->join('users', 'users.id', '=', 'reviews.user_id')
            ->select(
                'reviews.id',
                'reviews.product_id',
                'reviews.comment',
                'products.name as product_name',
                'users.name as customer_name'
            )
            ->orderByDesc('reviews.id')
            ->paginate(15);

        return view('admin.reviews.index', ['reviews' => $reviews]);
    }

    public function destroy(Review $review)
    {
        $paths = DB::transaction(function () use ($review) {
            $paths = DB::table('review_media')
                ->where('review_id', $review->id)
                ->pluck('path')
                ->all();

            $review->delete();

            return $paths;
        });

        Storage::disk('public')->delete($paths);

        return redirect()->route('admin.reviews.index')
            ->with('success', 'Đã xóa đánh giá.');
    }
}