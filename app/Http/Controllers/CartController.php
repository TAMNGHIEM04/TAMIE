<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\InventoryLots;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $summary = DB::transaction(function () use ($request) {
            $summary = $this->cartSummary($request);
            $variants = DB::table('product_variants')
                ->whereIn('product_id', $summary['items']->pluck('product_id')->unique())
                ->orderBy('id')
                ->get(['id', 'product_id', 'size', 'color', 'stock']);
            $available = ProductVariant::availableStocks($variants);

            foreach ($summary['items'] as $item) {
                $item->availableStock = $available->get($item->product_variant_id, 0);
            }

            $cartQuantities = $summary['items']->pluck('quantity', 'product_variant_id');
            foreach ($variants as $variant) {
                $variant->available = $available->get($variant->id, 0);
                $variant->inCart = (int) $cartQuantities->get($variant->id, 0);
                unset($variant->stock);
            }
            $summary['variantsByProduct'] = $variants->groupBy('product_id');

            return $summary;
        });

        $summary['activeReservation'] = $this
            ->activeReservation($request->user()->id)
            ->first();

        return view('cart.index', $summary);
    }

    public function checkout(Request $request)
    {
        $reservationId = $this->activeReservation($request->user()->id)->value('id');

        if ($reservationId !== null) {
            return redirect()->route('checkout.transfer.show', $reservationId);
        }

        $summary = $this->cartSummary($request);

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('checkout_error', 'Hãy thêm sản phẩm vào giỏ trước khi đặt hàng.');
        }

        return view('checkout.index', $summary);
    }

    public function placeOrder(Request $request)
    {
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['bail', 'required', 'string', 'regex:/\A(?:0|\+84)[1-9][0-9]{8,9}\z/'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cod,bank_transfer'],
        ], [
            'recipient_phone.required' => 'Hãy nhập số điện thoại người nhận.',
            'recipient_phone.string' => 'Số điện thoại người nhận không hợp lệ.',
            'recipient_phone.regex' => 'Hãy nhập số điện thoại Việt Nam đúng định dạng, ví dụ 0987654321 hoặc +84987654321.',
        ]);

        $usesTransfer = $data['payment_method'] === 'bank_transfer';

        if ($usesTransfer && ! is_file(public_path('images/qr.jpg'))) {
            throw ValidationException::withMessages([
                'payment_method' => 'Chuyển khoản QR hiện chưa khả dụng.',
            ]);
        }

        $userId = $request->user()->id;

        return DB::transaction(function () use ($data, $userId, $usesTransfer) {
            $this->lockCustomer($userId);
            $reservationId = $this->activeReservation($userId)->lockForUpdate()->value('id');

            if ($reservationId !== null) {
                return redirect()->route('checkout.transfer.show', $reservationId);
            }

            $items = DB::table('cart_items')
                ->where('user_id', $userId)
                ->orderBy('product_variant_id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Giỏ hàng đang trống.']);
            }

            $orderItems = [];
            $total = 0;

            foreach ($items as $item) {
                $variant = DB::table('product_variants')
                    ->where('id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if ($variant === null || $item->quantity > ProductVariant::availableStock($variant->id, $variant->stock)) {
                    throw ValidationException::withMessages([
                        'cart' => 'Một sản phẩm đã hết hoặc không đủ hàng. Hãy kiểm tra lại giỏ.',
                    ]);
                }

                $product = DB::table('products')->where('id', $variant->product_id)->first();
                $total += $product->price * $item->quantity;

                $orderItems[] = [
                    'cart_item_id' => $item->id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $product->name,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'unit_price' => $product->price,
                    'quantity' => $item->quantity,
                ];
            }

            $shipping = [
                'user_id' => $userId,
                'recipient_name' => $data['recipient_name'],
                'recipient_phone' => $data['recipient_phone'],
                'shipping_address' => $data['shipping_address'],
                'total_amount' => $total,
            ];

            if (! $usesTransfer) {
                return $this->orderPlaced($this->saveOrder($shipping, $orderItems, 'cod'));
            }

            $expiresAt = now()->addMinutes(15);
            $reservationId = DB::table('checkout_reservations')->insertGetId([
                ...$shipping,
                'expires_at' => $expiresAt,
            ]);
            DB::table('checkout_reservation_items')->insert(array_map(
                fn ($item) => $item + ['checkout_reservation_id' => $reservationId, 'expires_at' => $expiresAt],
                $orderItems
            ));

            return redirect()->route('checkout.transfer.show', $reservationId);
        }, 5);
    }

    public function showTransfer(Request $request, int $reservation)
    {
        $hold = $this->reservation($request->user()->id, $reservation)->first();
        abort_if($hold === null, 404);

        if ($hold->order_id !== null) {
            return redirect()->route('orders.show', $hold->order_id);
        }

        return response()->view('checkout.transfer', [
            'hold' => $hold,
            'expiresAt' => Carbon::parse($hold->expires_at),
        ])->header('Cache-Control', 'no-store');
    }

    public function confirmTransfer(Request $request, int $reservation)
    {
        $userId = $request->user()->id;

        return DB::transaction(function () use ($userId, $reservation) {
            $this->lockCustomer($userId);
            $hold = $this->reservation($userId, $reservation)->lockForUpdate()->first();
            abort_if($hold === null, 404);

            if ($hold->order_id !== null) {
                return redirect()->route('orders.show', $hold->order_id);
            }

            $itemsQuery = DB::table('checkout_reservation_items')
                ->where('checkout_reservation_id', $reservation);
            $items = (clone $itemsQuery)->orderBy('product_variant_id')->get()->map(fn ($item) => [
                'cart_item_id' => $item->cart_item_id,
                'product_variant_id' => $item->product_variant_id,
                'product_name' => $item->product_name,
                'size' => $item->size,
                'color' => $item->color,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
            ])->all();

            $variants = DB::table('product_variants')
                ->whereIn('id', array_column($items, 'product_variant_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($hold->expires_at <= now()->toDateTimeString()
                || $items === [] || $variants->count() !== count($items)) {
                return redirect()->route('checkout.transfer.show', $reservation);
            }

            $orderId = $this->saveOrder([
                'user_id' => $userId,
                'recipient_name' => $hold->recipient_name,
                'recipient_phone' => $hold->recipient_phone,
                'shipping_address' => $hold->shipping_address,
                'total_amount' => $hold->total_amount,
            ], $items, 'bank_transfer');

            $itemsQuery->delete();
            $this->reservation($userId, $reservation)->update(['order_id' => $orderId]);

            return $this->orderPlaced($orderId);
        }, 5);
    }

    public function cancelTransfer(Request $request, int $reservation)
    {
        $userId = $request->user()->id;

        return DB::transaction(function () use ($userId, $reservation) {
            $this->lockCustomer($userId);
            $hold = $this->reservation($userId, $reservation)->lockForUpdate()->first();
            abort_if($hold === null, 404);

            if ($hold->order_id !== null) {
                return redirect()->route('orders.show', $hold->order_id);
            }

            $this->reservation($userId, $reservation)->update(['expires_at' => now()]);
            DB::table('checkout_reservation_items')->where('checkout_reservation_id', $reservation)->delete();

            return redirect()->route('checkout.index');
        }, 5);
    }

    private function saveOrder(array $shipping, array $items, string $paymentMethod): int
    {
        $variants = DB::table('product_variants')
            ->whereIn('id', array_column($items, 'product_variant_id'))
            ->orderBy('id')->lockForUpdate()->get(['id', 'stock', 'product_id'])
            ->keyBy('id');
        $referenceCosts = DB::table('products')->whereIn('id', $variants->pluck('product_id'))
            ->pluck('purchase_price', 'id');

        $orderId = DB::table('orders')->insertGetId([
            ...$shipping,
            'payment_method' => $paymentMethod,
            'transfer_reported_at' => $paymentMethod === 'bank_transfer' ? now() : null,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($items as $item) {
            unset($item['cart_item_id']);
            $variant = $variants->get($item['product_variant_id']);
            InventoryLots::accountForExistingStock($variant->id, $variant->stock, $referenceCosts->get($variant->product_id));
            $orderItemId = DB::table('order_items')->insertGetId(['order_id' => $orderId, ...$item]);
            $cost = InventoryLots::issue($variant->id, $orderItemId, $item['quantity']);
            DB::table('order_items')->where('id', $orderItemId)->update($cost);
            DB::table('product_variants')->where('id', $item['product_variant_id'])
                ->decrement('stock', $item['quantity'], ['updated_at' => now()]);
        }

        DB::table('cart_items')->where('user_id', $shipping['user_id'])
            ->whereIn('id', array_column($items, 'cart_item_id'))
            ->delete();

        return $orderId;
    }

    private function orderPlaced(int $orderId)
    {
        return redirect()->route('orders.show', ['order' => $orderId])
            ->with('success', "Đã đặt đơn #{$orderId}. Trạng thái: Chờ xác nhận.");
    }

    private function activeReservation(int $userId): Builder
    {
        return DB::table('checkout_reservations')
            ->where('user_id', $userId)
            ->whereNull('order_id')
            ->where('expires_at', '>', now());
    }

    private function reservation(int $userId, int $reservation): Builder
    {
        return DB::table('checkout_reservations')->where('user_id', $userId)->where('id', $reservation);
    }

    private function lockCustomer(int $userId): void
    {
        DB::table('users')->where('id', $userId)->lockForUpdate()->first();
    }

    private function lockEditableCart(int $userId): void
    {
        $this->lockCustomer($userId);

        if ($this->activeReservation($userId)->lockForUpdate()->first() !== null) {
            throw ValidationException::withMessages([
                'cart' => 'Bạn đang giữ hàng để chuyển khoản. Hãy vào giỏ hàng để tiếp tục thanh toán hoặc hủy giữ hàng trước khi thay đổi giỏ.',
            ]);
        }
    }

    private function cartSummary(Request $request): array
    {
        $items = DB::table('cart_items')
            ->join('product_variants', 'product_variants.id', '=', 'cart_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('cart_items.user_id', $request->user()->id)
            ->select(
                'cart_items.id',
                'cart_items.product_variant_id',
                'product_variants.product_id',
                'products.name',
                'products.price',
                'products.image',
                'product_variants.size',
                'product_variants.color',
                'product_variants.stock',
                'cart_items.quantity'
            )
            ->orderBy('cart_items.id')
            ->get();

        return [
            'items' => $items,
            'total' => $items->sum(fn ($item) => $item->price * $item->quantity),
        ];
    }

    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($product, $data, $userId) {
            $this->lockEditableCart($userId);

            $variant = $product->variants()
                ->whereKey($data['variant_id'])
                ->lockForUpdate()
                ->first();

            if (! $variant) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Size và màu đã chọn không thuộc sản phẩm này.',
                ]);
            }

            $cartItem = DB::table('cart_items')
                ->where('user_id', $userId)
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->first();

            $quantity = ($cartItem->quantity ?? 0) + $data['quantity'];

            if ($quantity > ProductVariant::availableStock($variant->id, $variant->stock)) {
                throw ValidationException::withMessages([
                    'quantity' => 'Tổng số lượng trong giỏ vượt quá tồn kho hiện tại.',
                ]);
            }

            if ($cartItem) {
                DB::table('cart_items')->where('id', $cartItem->id)->update([
                    'quantity' => $quantity,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('cart_items')->insert([
                    'user_id' => $userId,
                    'product_variant_id' => $variant->id,
                    'quantity' => $quantity,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }, 5);

        return redirect()->route('cart.index')
            ->with('success', 'Đã thêm sản phẩm vào giỏ.');
    }
    public function update(Request $request, int $item)
    {
        $data = $request->validate([
            'variant_id' => ['sometimes', 'required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
        ], ['variant_id.required' => 'Hãy chọn size và màu.', 'variant_id.integer' => 'Size và màu không hợp lệ.']);

        $userId = $request->user()->id;

        $merged = DB::transaction(function () use ($userId, $item, $data) {
            $this->lockEditableCart($userId);
            $cartItem = DB::table('cart_items')
                ->join('product_variants', 'product_variants.id', '=', 'cart_items.product_variant_id')
                ->where('cart_items.id', $item)
                ->where('cart_items.user_id', $userId)
                ->first(['cart_items.*', 'product_variants.product_id']);

            abort_if($cartItem === null, 404);
            $variant = DB::table('product_variants')
                ->where('id', $data['variant_id'] ?? $cartItem->product_variant_id)
                ->where('product_id', $cartItem->product_id)
                ->lockForUpdate()
                ->first();

            if ($variant === null) {
                throw ValidationException::withMessages(['variant_id' => 'Size và màu đã chọn không thuộc sản phẩm này.']);
            }

            $cart = DB::table('cart_items')->where('user_id', $userId);
            $existing = (clone $cart)->where('product_variant_id', $variant->id)->where('id', '!=', $item)
                ->lockForUpdate()->first();
            $available = ProductVariant::availableStock($variant->id, $variant->stock);
            $quantity = $data['quantity'];

            if ($quantity > $available - ($existing->quantity ?? 0)) {
                $message = $existing === null
                    ? "Số lượng vượt tồn khả dụng của size {$variant->size}, màu {$variant->color} ({$available} chiếc)."
                    : "Tổng số lượng sau khi gộp vượt tồn khả dụng của size {$variant->size}, màu {$variant->color} ({$available} chiếc).";
                throw ValidationException::withMessages(['quantity' => $message]);
            }

            (clone $cart)->where('id', $existing->id ?? $item)->update([
                'product_variant_id' => $variant->id,
                'quantity' => $quantity + ($existing->quantity ?? 0),
                'updated_at' => now(),
            ]);

            if ($existing !== null) {
                $cart->where('id', $item)->delete();
            }

            return $existing !== null;
        }, 5);

        return redirect()->route('cart.index')
            ->with('success', $merged ? 'Đã cập nhật và gộp vào dòng cùng size, màu.' : 'Đã cập nhật giỏ hàng.');
    }

    public function destroy(Request $request, int $item)
    {
        $userId = $request->user()->id;

        $deleted = DB::transaction(function () use ($userId, $item) {
            $this->lockEditableCart($userId);

            return DB::table('cart_items')
                ->where('id', $item)
                ->where('user_id', $userId)
                ->delete();
        }, 5);

        abort_if($deleted === 0, 404);

        return redirect()->route('cart.index')
            ->with('success', 'Đã xóa sản phẩm khỏi giỏ.');
    }
}
