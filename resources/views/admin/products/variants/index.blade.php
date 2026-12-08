@extends('layouts.store')

@section('title', 'Biến thể và tồn kho | TAMIE')

@section('content')
    <a href="{{ route('admin.products.index') }}" class="d-inline-block mb-3">
        Quay lại quản trị sản phẩm
    </a>

    <h1 class="admin-orders-title">Biến thể và tồn kho</h1>
    <p class="mb-4">Sản phẩm: <strong>{{ $product->name }}</strong></p>

    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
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

    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5 mb-3">Thêm biến thể</h2>

            <form action="{{ route('admin.products.variants.store', ['product' => $product->id]) }}"
                  method="POST" class="row g-3 align-items-end">
                @csrf
                <input type="hidden" name="form_id" value="create">

                <div class="col-12 col-md-3">
                    <label for="new-size" class="form-label">Size</label>
                    <input id="new-size" name="size" class="form-control"
                           value="{{ old('form_id') === 'create' ? old('size') : '' }}"
                           maxlength="20" placeholder="Ví dụ M" required>
                </div>

                <div class="col-12 col-md-4">
                    <label for="new-color" class="form-label">Màu</label>
                    <input id="new-color" name="color" class="form-control"
                           value="{{ old('form_id') === 'create' ? old('color') : '' }}"
                           maxlength="50" placeholder="Ví dụ Trắng" required>
                </div>

                <div class="col-12 col-md-3">
                    <label for="new-stock" class="form-label">Tồn kho</label>
                    <input id="new-stock" name="stock" type="number" class="form-control"
                           value="{{ old('form_id') === 'create' ? old('stock') : 0 }}"
                           min="0" step="1" required>
                </div>

                <div class="col-12 col-md-auto">
                    <button type="submit" class="btn btn-tamie">Thêm biến thể</button>
                </div>
            </form>
        </div>
    </section>

    <h2 class="h5 mb-3">Biến thể hiện có</h2>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Size</th>
                    <th scope="col">Màu</th>
                    <th scope="col">Tồn kho</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($variants as $variant)
                    @php
                        $formId = 'variant-' . $variant->id;
                        $retrying = old('form_id') === $formId;
                    @endphp

                    <tr>
                        <td>
                            <label class="visually-hidden" for="{{ $formId }}-size">
                                Size của biến thể {{ $variant->id }}
                            </label>
                            <input id="{{ $formId }}-size" form="{{ $formId }}"
                                   name="size" class="form-control"
                                   value="{{ $retrying ? old('size') : $variant->size }}"
                                   maxlength="20" required>
                        </td>

                        <td>
                            <label class="visually-hidden" for="{{ $formId }}-color">
                                Màu của biến thể {{ $variant->id }}
                            </label>
                            <input id="{{ $formId }}-color" form="{{ $formId }}"
                                   name="color" class="form-control"
                                   value="{{ $retrying ? old('color') : $variant->color }}"
                                   maxlength="50" required>
                        </td>

                        <td>
                            <label class="visually-hidden" for="{{ $formId }}-stock">
                                Tồn kho của biến thể {{ $variant->id }}
                            </label>
                            <input id="{{ $formId }}-stock" form="{{ $formId }}"
                                   name="stock" type="number" class="form-control"
                                   value="{{ $retrying ? old('stock') : $variant->stock }}"
                                   min="0" step="1" required>
                        </td>

                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <form id="{{ $formId }}" method="POST"
                                      action="{{ route('admin.products.variants.update', [
                                          'product' => $product->id,
                                          'variant' => $variant->id,
                                      ]) }}">
                                    @csrf
                                    @method('PATCH')

                                    <input type="hidden" name="form_id" value="{{ $formId }}">

                                    <button type="submit" class="btn btn-outline-dark btn-sm">
                                        Lưu
                                    </button>
                                </form>

                                <form method="POST"
                                      action="{{ route('admin.products.variants.destroy', [
                                          'product' => $product->id,
                                          'variant' => $variant->id,
                                      ]) }}"
                                      onsubmit="return confirm('Xóa biến thể này? Nếu đang có trong giỏ hàng, biến thể cũng sẽ được gỡ khỏi giỏ.');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        Xóa
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">Sản phẩm này chưa có biến thể.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection