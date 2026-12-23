<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th scope="col">Size</th>
                <th scope="col">Màu</th>
                <th scope="col" class="text-end">Số lượng</th>
                <th scope="col" class="text-end">Đơn giá</th>
                <th scope="col" class="text-end">Thành tiền</th>
                @if ($showLotBalance ?? false)
                    <th scope="col" class="text-end">Còn trong lô</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item['size'] }}</td>
                    <td>{{ $item['color'] }}</td>
                    <td class="text-end">{{ number_format($item['quantity'], 0, ',', '.') }}</td>
                    <td class="text-end text-nowrap">{{ number_format($item['unit_price'], 0, ',', '.') }} đ</td>
                    <td class="text-end text-nowrap">{{ number_format($item['quantity'] * $item['unit_price'], 0, ',', '.') }} đ</td>
                    @if ($showLotBalance ?? false)
                        <td class="text-end">
                            {{ $item['remaining_quantity'] === null ? 'Chưa theo dõi theo lô' : number_format($item['remaining_quantity'], 0, ',', '.') }}
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
