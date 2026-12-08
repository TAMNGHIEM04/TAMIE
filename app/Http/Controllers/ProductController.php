<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $selectedCategory = $request->integer('category_id');
        $keyword = $request->string('q')->trim()->value();

        $query = Product::query()->orderBy('name');

        if ($selectedCategory > 0) {
            $query->where('category_id', $selectedCategory);
        }

        if ($keyword !== '') {
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        return view('products.index', [
            'products' => $query->get(),
            'categories' => Category::orderBy('name')->get(),
            'selectedCategory' => $selectedCategory,
            'keyword' => $keyword,
        ]);
    }

    public function show(Product $product)
    {
        $reviews = DB::table('reviews')
            ->join('users', 'users.id', '=', 'reviews.user_id')
            ->where('reviews.product_id', $product->id)
            ->select('reviews.id', 'reviews.comment', 'users.name as customer_name')
            ->orderByDesc('reviews.id')
            ->get();

        $reviewMedia = DB::table('review_media')
            ->whereIn('review_id', $reviews->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('review_id');

        return view('products.show', [
            'product' => $product,
            'reviews' => $reviews,
            'reviewMedia' => $reviewMedia,
        ]);
    }
}