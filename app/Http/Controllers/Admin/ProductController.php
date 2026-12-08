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
    public function index()
    {
        $products = Product::with('category')->orderByDesc('id')->get();

        return view('admin.products.index', ['products' => $products]);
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
            'description' => ['required', 'string', 'max:5000'],
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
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

                $hasOrders = DB::table('order_items')
                    ->whereIn('product_variant_id', $variantIds)
                    ->exists();

                if ($hasOrders) {
                    return false;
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
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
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

        $product->category_id = $data['category_id'];
        $product->name = $data['name'];
        $product->price = $data['price'];
        $product->description = $data['description'] ?? null;
        $product->save();

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã cập nhật sản phẩm.');
    }
}
