@extends('layouts.store')

@section('title', 'Quản trị danh mục | TAMIE')

@section('content')
    <h1 id="admin-categories-title" class="admin-orders-title">Quản trị danh mục</h1>

    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    @if (session('warning'))
        <p class="alert alert-warning" role="alert">{{ session('warning') }}</p>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="filter-panel mb-4">
        <form action="{{ route('admin.categories.store') }}" method="POST"
              class="row g-3 align-items-end">
            @csrf

            <div class="col-12 col-md-6">
                <label for="category-name" class="form-label">Tên danh mục mới</label>
                <input id="category-name" name="name" class="form-control"
                       maxlength="255" required>
            </div>

            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-tamie">Thêm danh mục</button>
            </div>
        </form>
    </div>

    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="admin-categories-title">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Mã</th>
                    <th scope="col">Tên danh mục</th>
                    <th scope="col">Xóa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->id }}</td>
                        <td>
                            <form action="{{ route('admin.categories.update', ['category' => $category->id]) }}"
                                  method="POST" class="d-flex flex-wrap gap-2">
                                @csrf
                                @method('PATCH')

                                <label for="category-{{ $category->id }}" class="visually-hidden">
                                    Tên danh mục {{ $category->name }}
                                </label>
                                <input id="category-{{ $category->id }}" name="name"
                                       class="form-control w-auto"
                                       value="{{ $category->name }}" maxlength="255" required>

                                <button type="submit" class="btn btn-outline-dark">Lưu</button>
                            </form>
                        </td>
                        <td>
                            <form action="{{ route('admin.categories.destroy', ['category' => $category->id]) }}"
                                  method="POST"
                                  onsubmit="return confirm('Bạn có chắc muốn xóa danh mục này?');">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-outline-danger">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">Chưa có danh mục.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection