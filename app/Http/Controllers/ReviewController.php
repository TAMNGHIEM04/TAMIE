<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ReviewController extends Controller
{
    public function create(Request $request, int $order)
    {
        $orderData = $this->completedOrder($request, $order);
        $products = Review::reviewableProductsForOrder($order)->get();

        if ($products->isEmpty()) {
            return redirect()->route('orders.show', ['order' => $order]);
        }

        return view('orders.review', [
            'order' => $orderData,
            'products' => $products,
        ]);
    }

    public function store(Request $request, int $order)
    {
        $orderData = $this->completedOrder($request, $order);

        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'comment' => ['required', 'string'],
            'photos' => ['sometimes', 'array'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp'],
            'videos' => ['sometimes', 'array'],
            'videos.*' => ['required', 'file', 'mimes:mp4,webm'],
        ], [
            'product_id.required' => 'Hãy chọn sản phẩm cần đánh giá.',
            'comment.required' => 'Hãy nhập nội dung đánh giá.',
            'photos.*.mimes' => 'Ảnh phải là JPG, PNG hoặc WebP.',
            'videos.*.mimes' => 'Video phải là MP4 hoặc WebM.',
        ]);

        $canReviewProduct = Review::reviewableProductsForOrder($order)
            ->where('products.id', $data['product_id'])
            ->exists();

        if (! $canReviewProduct) {
            throw ValidationException::withMessages([
                'product_id' => 'Sản phẩm này không thuộc đơn hàng hoặc đã được đánh giá.',
            ]);
        }

        $media = [];

        try {
            foreach (['photos' => 'photo', 'videos' => 'video'] as $field => $kind) {
                foreach ($request->file($field, []) as $file) {
                    $path = $file->store('reviews', 'public');

                    if ($path === false) {
                        throw new RuntimeException('Không thể lưu tệp đánh giá.');
                    }

                    $media[] = ['kind' => $kind, 'path' => $path];
                }
            }

            DB::transaction(function () use ($orderData, $data, $media) {
                $review = new Review();
                $review->order_id = $orderData->id;
                $review->user_id = $orderData->user_id;
                $review->product_id = $data['product_id'];
                $review->comment = $data['comment'];
                $review->save();

                if ($media !== []) {
                    DB::table('review_media')->insert(array_map(
                        fn ($file) => ['review_id' => $review->id, ...$file],
                        $media
                    ));
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete(array_column($media, 'path'));

            if ($exception instanceof UniqueConstraintViolationException
                && Review::withTrashed()
                    ->where('order_id', $order)
                    ->where('product_id', $data['product_id'])
                    ->exists()) {
                throw ValidationException::withMessages([
                    'product_id' => 'Sản phẩm này đã được đánh giá trong đơn hàng.',
                ]);
            }

            report($exception);

            return back()->withInput()->withErrors([
                'review' => 'Không thể lưu đánh giá. Hãy chọn lại tệp và thử lại.',
            ]);
        }

        return redirect()->route('orders.show', ['order' => $order])
            ->with('success', 'Đã đăng đánh giá sản phẩm.');
    }

    private function completedOrder(Request $request, int $order)
    {
        $user = $request->user();

        abort_unless($user->role === 'customer', 403);

        $orderData = DB::table('orders')
            ->where('id', $order)
            ->where('user_id', $user->id)
            ->first();

        abort_if($orderData === null, 404);
        abort_unless($orderData->status === 'completed', 403, 'Đơn hàng chưa hoàn thành.');

        return $orderData;
    }
}
