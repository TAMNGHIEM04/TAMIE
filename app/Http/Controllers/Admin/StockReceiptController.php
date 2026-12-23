<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\InventoryLots;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockReceiptController extends Controller
{
    private const MAX_STOCK = 4_294_967_295;
    private const MAX_TOTAL_AMOUNT = 999_999_999_999_999;

    public function index()
    {
        $receipts = DB::table('stock_receipts')
            ->join('users', 'users.id', '=', 'stock_receipts.user_id')
            ->select('stock_receipts.*', 'users.name as receiver')
            ->orderByDesc('stock_receipts.received_at')
            ->orderByDesc('stock_receipts.id')
            ->paginate(15);

        return view('admin.stock-receipts.index', compact('receipts'));
    }

    public function show(int $receipt)
    {
        $receipt = DB::table('stock_receipts')
            ->join('users', 'users.id', '=', 'stock_receipts.user_id')
            ->select('stock_receipts.*', 'users.name as receiver')
            ->where('stock_receipts.id', $receipt)
            ->first();
        abort_if($receipt === null, 404);

        $items = DB::table('stock_receipt_items')
            ->leftJoin('inventory_lots', 'inventory_lots.stock_receipt_item_id', '=', 'stock_receipt_items.id')
            ->where('stock_receipt_items.stock_receipt_id', $receipt->id)
            ->orderBy('stock_receipt_items.id')
            ->select('stock_receipt_items.*', 'inventory_lots.remaining_quantity')
            ->get()
            ->map(fn ($item) => (array) $item);

        return view('admin.stock-receipts.show', compact('receipt', 'items'));
    }

    public function create(Product $product)
    {
        $variants = $product->variants()->orderBy('size')->orderBy('color')->get();

        return view('admin.stock-receipts.create', compact('product', 'variants'));
    }

    public function preview(Request $request, Product $product)
    {
        $data = $request->validate([
            'unit_price' => ['required', 'integer', 'min:1', 'max:'.self::MAX_STOCK],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_STOCK],
        ], [
            'unit_price.required' => 'Hãy nhập đơn giá của lần nhập hàng này.',
            'unit_price.integer' => 'Đơn giá nhập phải là số nguyên VND.',
            'unit_price.min' => 'Đơn giá nhập phải lớn hơn 0.',
            'unit_price.max' => 'Đơn giá nhập vượt giới hạn lưu trữ.',
            'quantities.required' => 'Hãy nhập số lượng cho ít nhất một biến thể.',
            'quantities.array' => 'Danh sách số lượng không hợp lệ.',
            'quantities.*.integer' => 'Số lượng nhập phải là số nguyên.',
            'quantities.*.min' => 'Số lượng nhập phải từ 0 trở lên.',
            'quantities.*.max' => 'Số lượng nhập vượt giới hạn tồn kho.',
        ]);

        $quantities = array_filter(array_map('intval', $data['quantities']));
        if ($quantities === []) {
            throw ValidationException::withMessages(['quantities' => 'Hãy nhập số lượng lớn hơn 0 cho ít nhất một biến thể.']);
        }

        $variants = $product->variants()->orderBy('size')->orderBy('color')->get();
        $unitPrice = (int) $data['unit_price'];
        $draft = $this->prepareReceipt($variants->keyBy('id'), $quantities, $unitPrice);
        $confirmation = Crypt::encryptString(json_encode([
            'id' => (string) Str::uuid(),
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantities' => $quantities,
            'unit_price' => $unitPrice,
            'variants' => $draft['variants'],
        ], JSON_THROW_ON_ERROR));

        return view('admin.stock-receipts.create', compact('product', 'variants', 'quantities', 'unitPrice', 'draft', 'confirmation'));
    }

    public function store(Request $request, Product $product)
    {
        $data = $request->validate(['confirmation' => ['required', 'string']]);

        try {
            $confirmation = json_decode(Crypt::decryptString($data['confirmation']), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException | \JsonException) {
            throw ValidationException::withMessages(['confirmation' => 'Xác nhận không hợp lệ. Hãy kiểm tra lại số lượng nhập.']);
        }

        abort_unless(
            ($confirmation['user_id'] ?? null) === $request->user()->id
                && ($confirmation['product_id'] ?? null) === $product->id
                && isset($confirmation['id'], $confirmation['product_name'], $confirmation['unit_price'], $confirmation['quantities'], $confirmation['variants']),
            403
        );

        try {
            $receiptId = DB::transaction(function () use ($product, $confirmation) {
                // Serialize confirmations for this product, including retries of the same form.
                $current = Product::query()->lockForUpdate()->findOrFail($product->id);
                $saved = DB::table('stock_receipts')->where('confirmation_id', $confirmation['id'])->value('id');
                if ($saved !== null) {
                    return $saved;
                }

                if ($current->name !== $confirmation['product_name']) {
                    throw ValidationException::withMessages(['confirmation' => 'Thông tin sản phẩm đã đổi. Hãy kiểm tra lại phiếu.']);
                }

                $quantities = $confirmation['quantities'];
                $variants = $current->variants()->whereKey(array_keys($quantities))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $draft = $this->prepareReceipt($variants, $quantities, $confirmation['unit_price']);

                if ($draft['variants'] !== $confirmation['variants']) {
                    throw ValidationException::withMessages(['confirmation' => 'Size hoặc màu đã đổi. Hãy kiểm tra lại phiếu.']);
                }

                $receivedAt = now();
                $receiptId = DB::table('stock_receipts')->insertGetId([
                    'confirmation_id' => $confirmation['id'],
                    'product_id' => $current->id,
                    'user_id' => $confirmation['user_id'],
                    'product_name' => $current->name,
                    'total_quantity' => $draft['total_quantity'],
                    'total_amount' => $draft['total_amount'],
                    'received_at' => $receivedAt,
                ]);

                foreach ($draft['items'] as $item) {
                    InventoryLots::accountForExistingStock($item['product_variant_id'], $item['stock_before'], $current->purchase_price);
                    $receiptItemId = DB::table('stock_receipt_items')->insertGetId(['stock_receipt_id' => $receiptId, ...$item]);
                    InventoryLots::receive($item['product_variant_id'], $receiptItemId, $item['quantity'], $item['unit_price']);
                    DB::table('product_variants')->where('id', $item['product_variant_id'])
                        ->increment('stock', $item['quantity'], ['updated_at' => $receivedAt]);
                }

                return $receiptId;
            }, 5);
        } catch (ValidationException $exception) {
            return redirect()->route('admin.products.stock-receipts.create', $product)
                ->withErrors($exception->errors())
                ->withInput(['quantities' => $confirmation['quantities'], 'unit_price' => $confirmation['unit_price']]);
        }

        return redirect()->route('admin.stock-receipts.show', $receiptId)->with('success', 'Đã lưu phiếu nhập.');
    }

    private function prepareReceipt(Collection $variants, array $quantities, int $unitPrice): array
    {
        if ($unitPrice < 1) {
            throw ValidationException::withMessages(['unit_price' => 'Đơn giá nhập phải lớn hơn 0.']);
        }

        $items = [];
        $variantLabels = [];
        $totalQuantity = 0;
        $totalAmount = 0;

        foreach ($quantities as $variantId => $quantity) {
            $variant = $variants->get($variantId);
            if ($variant === null) {
                throw ValidationException::withMessages(['quantities' => 'Có biến thể không còn thuộc sản phẩm này. Hãy kiểm tra lại phiếu.']);
            }
            if ($quantity > self::MAX_STOCK - $variant->stock) {
                throw ValidationException::withMessages(['quantities' => 'Số lượng nhập làm tồn kho của một biến thể vượt giới hạn.']);
            }
            if ($quantity > intdiv(self::MAX_TOTAL_AMOUNT - $totalAmount, $unitPrice)) {
                throw ValidationException::withMessages(['quantities' => 'Tổng tiền vượt giới hạn của một phiếu nhập.']);
            }

            $variantLabels[$variantId] = [$variant->size, $variant->color];
            $items[] = [
                'product_variant_id' => $variant->id,
                'size' => $variant->size,
                'color' => $variant->color,
                'quantity' => $quantity,
                'stock_before' => $variant->stock,
                'unit_price' => $unitPrice,
            ];
            $totalQuantity += $quantity;
            $totalAmount += $quantity * $unitPrice;
        }

        return [
            'items' => $items,
            'variants' => $variantLabels,
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalAmount,
        ];
    }
}
