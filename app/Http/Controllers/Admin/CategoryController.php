<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    private const NAME_MESSAGES = [
        'name.required' => 'Hãy nhập tên danh mục.',
        'name.string' => 'Tên danh mục phải là văn bản.',
        'name.max' => 'Tên danh mục tối đa 255 ký tự.',
        'name.unique' => 'Tên danh mục đã tồn tại.',
    ];

    public function index()
    {
        return view('admin.categories.index', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
        ], self::NAME_MESSAGES);

        $category = new Category();
        $category->name = $data['name'];
        $category->save();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Đã thêm danh mục.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category),
            ],
        ], self::NAME_MESSAGES);

        $category->name = $data['name'];
        $category->save();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroy(Category $category)
    {
        try {
            $category->delete();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
                throw $exception;
            }

            return redirect()->route('admin.categories.index')
                ->with('warning', 'Danh mục đang có sản phẩm. Hãy chuyển các sản phẩm sang danh mục khác trước khi xóa.');
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Đã xóa danh mục.');
    }
}
