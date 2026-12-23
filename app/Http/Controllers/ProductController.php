<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    private const FEATURED_COVERS = [
        'tamie-demo-outer-03-1.webp',
        'tamie-demo-dress-06-1.webp',
        'tamie-demo-shoe-01-1.webp',
        'tamie-demo-bag-01-1.webp',
        'tamie-demo-outer-06-1.webp',
        'tamie-demo-shirt-04-1.webp',
        'tamie-demo-dress-07-1.webp',
        'tamie-demo-accessory-06-1.webp',
    ];

    public function home()
    {
        return view('home', ['featuredProducts' => $this->featuredProducts()->take(4)]);
    }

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

        $products = $query->get();
        if ($selectedCategory <= 0 && $keyword === '') {
            $featured = $this->featuredProducts();
            $products = $featured->concat($products->except($featured->modelKeys()));
        }

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'selectedCategory' => $selectedCategory,
            'keyword' => $keyword,
        ]);
    }

    private function featuredProducts(): Collection
    {
        $reservedStock = DB::table('checkout_reservation_items')
            ->selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('product_variant_id', 'product_variants.id')
            ->where('expires_at', '>', now());
        $rank = array_flip(self::FEATURED_COVERS);

        return Product::whereIn('image', self::FEATURED_COVERS)
            ->where('name', 'not like', '%?%')
            ->whereHas('variants', fn (Builder $variants) => $variants->where('stock', '>', $reservedStock))
            ->orderBy('id')
            ->get()
            ->filter(fn (Product $product) => isset($rank[$product->image])
                && is_file(public_path('images/' . $product->image)))
            ->sortBy(fn (Product $product) => $rank[$product->image])
            ->unique('image')
            ->values();
    }

    public function show(Product $product)
    {
        $product->load('variants');

        $reviews = Review::query()
            ->join('users', 'users.id', '=', 'reviews.user_id')
            ->where('reviews.product_id', $product->id)
            ->whereNull('reviews.hidden_at')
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
            'hasStock' => $product->variants->contains(fn ($variant) => $variant->stock > 0),
            'reviews' => $reviews,
            'reviewMedia' => $reviewMedia,
        ]);
    }
}
