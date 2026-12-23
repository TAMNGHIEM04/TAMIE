<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Review::query()
            ->join('products', 'products.id', '=', 'reviews.product_id')
            ->join('users', 'users.id', '=', 'reviews.user_id')
            ->select(
                'reviews.id',
                'reviews.product_id',
                'reviews.comment',
                'reviews.hidden_at',
                'products.name as product_name',
                'users.name as customer_name'
            )
            ->orderByDesc('reviews.id')
            ->paginate(15);

        return view('admin.reviews.index', ['reviews' => $reviews]);
    }

    public function updateVisibility(Request $request, Review $review)
    {
        $data = $request->validate(['visibility' => ['required', 'in:hidden,visible']]);
        $hidden = $data['visibility'] === 'hidden';
        $updates = Review::query()->whereKey($review->id);

        if ($hidden) {
            $updates->whereNull('hidden_at')->update(['hidden_at' => now()]);
        } else {
            $updates->whereNotNull('hidden_at')->update(['hidden_at' => null]);
        }

        return redirect()->route('admin.reviews.index')
            ->with('success', $hidden ? 'Đã ẩn đánh giá.' : 'Đã hiện lại đánh giá.');
    }
}
