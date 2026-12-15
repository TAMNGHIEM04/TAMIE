<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const PURCHASE_PRICE_RULES = ['integer', 'min:1', 'max:4294967295'];

    private const PURCHASE_PRICE_MESSAGES = [
        'purchase_price.required' => 'Hãy nhập giá nhập.',
        'purchase_price.integer' => 'Giá nhập phải là số nguyên VND.',
        'purchase_price.min' => 'Giá nhập phải lớn hơn 0.',
        'purchase_price.max' => 'Giá nhập vượt quá giới hạn lưu trữ.',
    ];

    public function index(Request $request)
    {
        $keyword = $request->string('q')->trim()->value();
        $query = Product::with('category')->orderByDesc('id');

        if ($keyword !== '') {
            $search = strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("products.name LIKE ? ESCAPE '!'", ['%' . $search . '%']);
        }

        return view('admin.products.index', [
            'products' => $query->get(),
            'keyword' => $keyword,
        ]);
    }

    public function create()
    {
        return view('admin.products.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'purchase_price' => ['required', ...self::PURCHASE_PRICE_RULES],
            'description' => ['required', 'string', 'max:5000'],
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], self::PURCHASE_PRICE_MESSAGES + [
            'images.required' => 'Hãy chọn ít nhất một ảnh sản phẩm.',
            'images.*.image' => 'Mỗi file được chọn phải là ảnh.',
            'images.*.mimes' => 'Ảnh phải có định dạng JPG, PNG hoặc WebP.',
            'images.*.max' => 'Mỗi ảnh tối đa 4 MB.',
        ]);

        $directory = public_path('images');
        $filenames = [];

        try {
            File::ensureDirectoryExists($directory);

            foreach ($request->file('images') as $image) {
                $filename = $image->hashName();
                $image->move($directory, $filename);
                $filenames[] = $filename;
            }

            DB::transaction(function () use ($data, $filenames) {
                $product = new Product();
                $product->category_id = $data['category_id'];
                $product->name = $data['name'];
                $product->price = $data['price'];
                $product->purchase_price = $data['purchase_price'];
                $product->description = $data['description'];
                $product->image = $filenames[0];
                $product->save();

                foreach (array_slice($filenames, 1) as $filename) {
                    $photo = new \App\Models\ProductImage();
                    $photo->filename = $filename;
                    $product->images()->save($photo);
                }
            });
        } catch (\Throwable $exception) {
            foreach ($filenames as $filename) {
                File::delete($directory . DIRECTORY_SEPARATOR . $filename);
            }

            report($exception);

            return back()->withInput()->withErrors([
                'product' => 'Thêm sản phẩm thất bại. Vui lòng chọn lại ảnh và thử lại.',
            ]);
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã thêm sản phẩm.');
    }
    public function destroy(Product $product)
    {
        try {
            $deleted = DB::transaction(function () use ($product) {
                $current = Product::query()
                    ->lockForUpdate()
                    ->findOrFail($product->id);

                $variantIds = $current->variants()
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->pluck('id');

                if (DB::table('stock_receipts')->where('product_id', $current->id)->exists()) {
                    throw ValidationException::withMessages([
                        'product' => 'Sản phẩm đã có phiếu nhập nên không thể xóa.',
                    ]);
                }

                $hasOrders = DB::table('order_items')
                    ->whereIn('product_variant_id', $variantIds)
                    ->exists();

                if ($hasOrders) {
                    return false;
                }

                if ($current->variants()->where('stock', '>', 0)->exists()) {
                    throw ValidationException::withMessages([
                        'product' => 'Sản phẩm vẫn còn tồn kho nên không thể xóa.',
                    ]);
                }

                foreach ($variantIds as $variantId) {
                    if (ProductVariant::reservedQuantity($variantId) > 0) {
                        throw ValidationException::withMessages([
                            'product' => 'Sản phẩm có biến thể đang được giữ để chuyển khoản nên chưa thể xóa.',
                        ]);
                    }
                }

                DB::table('cart_items')
                    ->whereIn('product_variant_id', $variantIds)
                    ->delete();

                $current->variants()->delete();
                $current->delete();

                return true;
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('admin.products.index')
                ->with('warning', 'Xóa sản phẩm thất bại. Vui lòng thử lại.');
        }

        if (! $deleted) {
            return redirect()->route('admin.products.index')
                ->with('warning', 'Sản phẩm đã xuất hiện trong đơn hàng nên không thể xóa.');
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã xóa sản phẩm.');
    }
    public function edit(Product $product)
    {
        $product->load('images');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'purchasePriceLocked' => $product->purchase_price !== null && $this->hasPurchaseHistory($product),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'purchase_price' => ['nullable', ...self::PURCHASE_PRICE_RULES],
            'description' => ['nullable', 'string', 'max:5000'],
        ], self::PURCHASE_PRICE_MESSAGES + [
            'category_id.required' => 'Hãy chọn danh mục.',
            'category_id.exists' => 'Danh mục đã chọn không còn tồn tại.',
            'name.required' => 'Hãy nhập tên sản phẩm.',
            'name.max' => 'Tên sản phẩm tối đa 255 ký tự.',
            'price.required' => 'Hãy nhập giá bán.',
            'price.integer' => 'Giá phải là số nguyên VND.',
            'price.min' => 'Giá bán phải lớn hơn 0.',
            'price.max' => 'Giá bán vượt quá giới hạn lưu trữ.',
            'description.max' => 'Mô tả tối đa 5.000 ký tự.',
        ]);

        DB::transaction(function () use ($product, $data) {
            $current = Product::query()->lockForUpdate()->findOrFail($product->id);

            if (isset($data['purchase_price']) && (int) $data['purchase_price'] !== (int) $current->purchase_price) {
                if ($current->purchase_price !== null && $this->hasPurchaseHistory($current)) {
                    throw ValidationException::withMessages([
                        'purchase_price' => 'Giá nhập đã cố định vì sản phẩm đã có phiếu nhập hoặc đơn hàng.',
                    ]);
                }

                $current->purchase_price = $data['purchase_price'];
            }

            $current->category_id = $data['category_id'];
            $current->name = $data['name'];
            $current->price = $data['price'];
            $current->description = $data['description'] ?? null;
            $current->save();
        }, 5);

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã cập nhật sản phẩm.');
    }

    private function hasPurchaseHistory(Product $product): bool
    {
        return DB::table('stock_receipts')->where('product_id', $product->id)->exists()
            || DB::table('order_items')
                ->whereIn('product_variant_id', $product->variants()->select('id'))
                ->exists();
    }
}
