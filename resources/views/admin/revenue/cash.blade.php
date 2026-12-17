<details class="card p-3">
    <summary class="business-cash-toggle h5 mb-0">Chi tiết thu chi</summary>

    <p class="text-body-secondary small mt-3 mb-3">
        COD ghi thu khi đơn hoàn thành, QR ghi thu khi xác nhận nhận tiền. Tiền chi ghi vào ngày nhập hàng hoặc ngày xác nhận hoàn tiền.
    </p>

    <dl class="business-metrics mb-3">
        <div>
            <dt>Tổng thu</dt>
            <dd>{{ $money($summary['cash_in']) }}</dd>
        </div>
        <div>
            <dt>Tổng chi</dt>
            <dd>{{ $money($summary['cash_out']) }}</dd>
            <small>Chi nhập hàng {{ $money($summary['purchases']) }} · Hoàn tiền {{ $money($summary['refunds']) }}</small>
        </div>
        <div>
            <dt>Dòng tiền ròng</dt>
            <dd>{{ $money($summary['net_cash']) }}</dd>
        </div>
    </dl>

    @php($cashPeriods = array_filter($periods, fn ($period) => $period['cash_in'] !== 0 || $period['cash_out'] !== 0))
    @if ($cashPeriods !== [])
        @include('admin.revenue.chart', [
            'chartId' => 'cash-chart',
            'chartTitle' => 'Tổng thu và tổng chi',
            'periods' => $cashPeriods,
            'series' => [
                'cash_in' => ['Tổng thu', 'sales'],
                'cash_out' => ['Tổng chi', 'cost'],
            ],
        ])
        <div class="table-responsive mt-3" tabindex="0" role="region" aria-label="Chi tiết thu chi theo kỳ">
            <table class="table table-sm align-middle business-report-table">
                <thead class="table-light">
                    <tr>
                        <th scope="col">{{ $group === 'month' ? 'Tháng' : 'Ngày' }}</th>
                        <th scope="col" class="text-end">Tổng thu</th>
                        <th scope="col" class="text-end">Chi nhập hàng</th>
                        <th scope="col" class="text-end">Hoàn tiền</th>
                        <th scope="col" class="text-end">Tổng chi</th>
                        <th scope="col" class="text-end">Dòng tiền ròng</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cashPeriods as $key => $period)
                        <tr>
                            <th scope="row">{{ $periodLabel($key) }}</th>
                            @foreach (['cash_in', 'purchases', 'refunds', 'cash_out', 'net_cash'] as $metric)
                                <td class="text-end">{{ $money($period[$metric]) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</details>
