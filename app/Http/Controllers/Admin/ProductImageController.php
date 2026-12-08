<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class ProductImageController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'images.required' => 'Hãy chọn ít nhất một ảnh.',
            'images.*.image' => 'Mỗi tệp được chọn phải là ảnh.',
            'images.*.mimes' => 'Ảnh phải có định dạng JPG, PNG hoặc WebP.',
            'images.*.max' => 'Mỗi ảnh tối đa 4 MB.',
        ]);

        $directory = public_path('images');
        $filenames = [];

        try {
            File::ensureDirectoryExists($directory);

            foreach ($data['images'] as $image) {
                $filename = $image->hashName();
                $image->move($directory, $filename);
                $filenames[] = $filename;
            }

            DB::transaction(function () use ($product, $filenames) {
                $current = Product::query()->lockForUpdate()->findOrFail($product->id);

                foreach ($filenames as $filename) {
                    if (! $current->image) {
                        $current->image = $filename;
                        $current->save();

                        continue;
                    }

                    $photo = new ProductImage();
                    $photo->filename = $filename;
                    $current->images()->save($photo);
                }
            }, 3);
        } catch (Throwable $exception) {
            foreach ($filenames as $filename) {
                File::delete($directory . DIRECTORY_SEPARATOR . $filename);
            }

            report($exception);

            return back()->withErrors([
                'images' => 'Không thể thêm ảnh. Hãy chọn lại ảnh và thử lại.',
            ]);
        }

        return $this->backToEdit($product, 'Đã thêm ảnh vào bộ ảnh.');
    }

    public function makeCover(Product $product, int $photo)
    {
        DB::transaction(function () use ($product, $photo) {
            $current = Product::query()->lockForUpdate()->findOrFail($product->id);
            $selected = $current->images()->findOrFail($photo);

            $oldCover = $current->image;
            $current->image = $selected->filename;
            $current->save();

            if ($oldCover) {
                $selected->filename = $oldCover;
                $selected->save();
            } else {
                $selected->delete();
            }
        }, 3);

        return $this->backToEdit($product, 'Đã đổi ảnh bìa.');
    }

    public function destroy(Product $product, int $photo)
    {
        DB::transaction(function () use ($product, $photo) {
            $current = Product::query()->lockForUpdate()->findOrFail($product->id);

            $current->images()->findOrFail($photo)->delete();
        }, 3);

        return $this->backToEdit($product, 'Đã xóa ảnh khỏi bộ ảnh.');
    }

    private function backToEdit(Product $product, string $message)
    {
        return redirect()->route('admin.products.edit', ['product' => $product->id])
            ->with('images_success', $message);
    }
}