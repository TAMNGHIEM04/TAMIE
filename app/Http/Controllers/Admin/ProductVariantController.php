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
        $variants = $product->variants()->orderBy('size')->orderBy('color')->get();

        return view('admin.products.variants.index', [
            'product' => $product,
            'variants' => $variants,
            'editLocks' => $this->editLocks($variants->modelKeys()),
        ]);
    }

    private function editLocks(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $reserved = ProductVariant::activeReservations()
            ->whereIn('product_variant_id', $variantIds)
            ->distinct()->pluck('product_variant_id')->all();

        $ordered = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.product_variant_id', $variantIds)
            ->whereIn('orders.status', ['pending', 'confirmed', 'shipping'])
            ->distinct()->pluck('order_items.product_variant_id')->all();

        return array_fill_keys($reserved, 'Biến thể đang được giữ để thanh toán QR.')
            + array_fill_keys($ordered, 'Biến thể thuộc đơn hàng chưa hoàn tất.');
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
            ->with('success', 'Đã cập nhật biến thể.');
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

            if (DB::table('stock_receipt_items')->where('product_variant_id', $variantData->id)->exists()) {
                throw ValidationException::withMessages([
                    'variant' => 'Biến thể đã xuất hiện trong phiếu nhập nên không thể xóa.',
                ]);
            }

            if ($variantData->stock > 0) {
                throw ValidationException::withMessages([
                    'variant' => 'Biến thể vẫn còn tồn kho nên không thể xóa.',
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
            'stock' => ['missing'],
        ], [
            'size.required' => 'Hãy nhập size.',
            'size.max' => 'Size tối đa 20 ký tự.',
            'color.required' => 'Hãy nhập màu.',
            'color.max' => 'Tên màu tối đa 50 ký tự.',
            'color.unique' => 'Sản phẩm đã có tổ hợp size và màu này.',
            'stock.missing' => 'Tồn kho được cập nhật qua phiếu nhập và đơn hàng.',
        ]);

        try {
            DB::transaction(function () use ($product, $variant, $data) {
                if ($variant->exists) {
                    $variant = $product->variants()->whereKey($variant->id)->lockForUpdate()->firstOrFail();
                    if ($variant->size === $data['size'] && $variant->color === $data['color']) {
                        return;
                    }

                    // Checkout locks the same variant before reserving stock or creating an order.
                    $reason = $this->editLocks([$variant->id])[$variant->id] ?? null;
                    if ($reason !== null) {
                        throw ValidationException::withMessages([
                            'variant' => $reason.' Chưa thể thay đổi size hoặc màu.',
                        ]);
                    }
                }

                $variant->size = $data['size'];
                $variant->color = $data['color'];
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
