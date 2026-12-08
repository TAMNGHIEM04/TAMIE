<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class ProductVariantController extends Controller
{
    public function index(Product $product)
    {
        return view('admin.products.variants.index', [
            'product' => $product,
            'variants' => $product->variants()->orderBy('size')->orderBy('color')->get(),
        ]);
    }

    public function store(Request $request, Product $product)
    {
        $variant = new ProductVariant();

        $this->saveVariant($request, $product, $variant);

        return redirect()
            ->route('admin.products.variants.index', ['product' => $product->id])
            ->with('success', 'Đã thêm biến thể.');
    }

    public function update(Request $request, Product $product, int $variant)
    {
        $variantData = $product->variants()->findOrFail($variant);

        $this->saveVariant($request, $product, $variantData);

        return redirect()
            ->route('admin.products.variants.index', ['product' => $product->id])
            ->with('success', 'Đã cập nhật biến thể và tồn kho.');
    }
    public function destroy(Product $product, int $variant)
    {
        DB::transaction(function () use ($product, $variant) {
            $variantData = $product->variants()
                ->whereKey($variant)
                ->lockForUpdate()
                ->firstOrFail();

            $hasOrders = DB::table('order_items')
                ->where('product_variant_id', $variantData->id)
                ->exists();

            if ($hasOrders) {
                throw ValidationException::withMessages([
                    'variant' => 'Biến thể này đã xuất hiện trong đơn hàng nên không thể xóa.',
                ]);
            }

            if (ProductVariant::reservedQuantity($variantData->id) > 0) {
                throw ValidationException::withMessages([
                    'variant' => 'Biến thể này đang được giữ để chuyển khoản nên chưa thể xóa.',
                ]);
            }

            DB::table('cart_items')
                ->where('product_variant_id', $variantData->id)
                ->delete();

            $variantData->delete();
        }, 3);

        return redirect()
            ->route('admin.products.variants.index', ['product' => $product->id])
            ->with('success', 'Đã xóa biến thể.');
    }
    private function saveVariant(Request $request, Product $product, ProductVariant $variant): void
    {
        $uniqueColorForSize = Rule::unique('product_variants', 'color')
            ->where('product_id', $product->id)
            ->where('size', $request->input('size'));

        if ($variant->exists) {
            $uniqueColorForSize->ignore($variant);
        }

        $data = $request->validate([
            'size' => ['required', 'string', 'max:20'],
            'color' => ['required', 'string', 'max:50', $uniqueColorForSize],
            'stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ], [
            'size.required' => 'Hãy nhập size.',
            'size.max' => 'Size tối đa 20 ký tự.',
            'color.required' => 'Hãy nhập màu.',
            'color.max' => 'Tên màu tối đa 50 ký tự.',
            'color.unique' => 'Sản phẩm đã có tổ hợp size và màu này.',
            'stock.required' => 'Hãy nhập số lượng tồn.',
            'stock.integer' => 'Số lượng tồn phải là số nguyên.',
            'stock.min' => 'Số lượng tồn không được âm.',
            'stock.max' => 'Số lượng tồn vượt quá giới hạn lưu trữ.',
        ]);

        try {
            DB::transaction(function () use ($product, $variant, $data) {
                if ($variant->exists) {
                    $variant = $product->variants()->whereKey($variant->id)->lockForUpdate()->firstOrFail();

                    if ($data['stock'] < ProductVariant::reservedQuantity($variant->id)) {
                        throw ValidationException::withMessages([
                            'stock' => 'Tồn kho phải đủ cho số lượng đang được giữ để chuyển khoản.',
                        ]);
                    }
                }

                $variant->size = $data['size'];
                $variant->color = $data['color'];
                $variant->stock = $data['stock'];
                $product->variants()->save($variant);
            }, 5);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages([
                    'color' => 'Sản phẩm đã có tổ hợp size và màu này.',
                ]);
            }

            report($exception);

            throw ValidationException::withMessages([
                'variant' => 'Lưu biến thể thất bại. Vui lòng thử lại.',
            ]);
        }
    }
}
