@if ($item->lot_allocations->isEmpty())
    <p class="small text-body-secondary mb-0 mt-2">Dòng sản phẩm này chưa có dữ liệu xuất theo lô.</p>
@else
    @php
        $formatCost = static fn ($amount) => $amount === null
            ? 'Chưa có dữ liệu'
            : rtrim(rtrim(number_format((string) $amount, 4, ',', '.'), '0'), ',').' đ';
    @endphp

    <details class="mt-2">
        <summary class="small fw-semibold">Xem lô đã xuất ({{ $item->lot_allocations->count() }})</summary>
        @if ($order->status === 'cancelled')
            <p class="small text-body-secondary mb-2 mt-2">Đã hoàn tồn về các lô dưới đây.</p>
        @endif

        <div class="table-responsive mt-2" tabindex="0" role="region" aria-label="Các lô đã xuất của {{ $item->product_name }}">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Lô đã xuất</th>
                        <th scope="col" class="text-end">Số lượng</th>
                        <th scope="col" class="text-end">Giá vốn mỗi chiếc</th>
                        <th scope="col" class="text-end">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($item->lot_allocations as $allocation)
                        <tr>
                            <th scope="row" class="fw-normal">
                                @if ($allocation->stock_receipt_id !== null)
                                    <a href="{{ route('admin.stock-receipts.show', $allocation->stock_receipt_id) }}">
                                        Phiếu nhập #{{ $allocation->stock_receipt_id }}
                                    </a>
                                @elseif ($allocation->source === 'legacy_return')
                                    Lô hoàn từ đơn cũ #{{ $allocation->lot_id }}
                                @else
                                    Lô tồn đầu kỳ #{{ $allocation->lot_id }}
                                @endif
                            </th>
                            <td class="text-end">{{ $allocation->quantity }}</td>
                            <td class="text-end text-nowrap">{{ $formatCost($allocation->unit_cost) }}</td>
                            <td class="text-end text-nowrap">{{ $formatCost($allocation->line_cost) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row">Tổng</th>
                        <td class="text-end fw-semibold">{{ $item->lot_allocations->sum('quantity') }}</td>
                        <td></td>
                        <td class="text-end fw-semibold text-nowrap">{{ $formatCost($item->lot_total_cost) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </details>
@endif
