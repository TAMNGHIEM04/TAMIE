@extends('layouts.store')

@section('title', 'Thống kê doanh thu | TAMIE')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/business-report.css') }}">

    @php
        $summary = $report['summary'];
        $periods = $report['periods'];
        $salesPeriods = array_filter($periods, fn ($period) => $period['order_count'] > 0);
        $money = fn ($amount) => $amount === null ? '—' : number_format($amount, 0, ',', '.') . ' ₫';
        $periodLabel = fn ($key) => \Carbon\CarbonImmutable::parse($key)
            ->format($group === 'month' ? 'm/Y' : 'd/m/Y');
    @endphp

    <h1 id="admin-revenue-title" class="admin-orders-title business-report-heading">Thống kê doanh thu</h1>

    @if ($errors->any())
        <ul class="alert alert-danger list-unstyled" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('admin.revenue.index') }}" method="GET" class="filter-panel mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-xl-3">
                <label for="from" class="form-label">Từ ngày</label>
                <input id="from" name="from" type="date" class="form-control" value="{{ old('from', $from) }}" required>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <label for="to" class="form-label">Đến ngày</label>
                <input id="to" name="to" type="date" class="form-control" value="{{ old('to', $to) }}" required>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <label for="group" class="form-label">Nhóm theo</label>
                <select id="group" name="group" class="form-select">
                    <option value="day" @selected(old('group', $group) === 'day')>Ngày</option>
                    <option value="month" @selected(old('group', $group) === 'month')>Tháng</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <button type="submit" class="btn btn-tamie">Xem thống kê</button>
            </div>
        </div>
    </form>

    @if ($salesPeriods === [])
        <p class="alert alert-light border" role="status">Chưa có đơn hoàn thành trong khoảng thời gian đã chọn.</p>
    @endif

    <section class="mb-4" aria-labelledby="business-summary-title">
        <h2 id="business-summary-title" class="h5 mb-3 business-report-heading">Kết quả bán hàng</h2>
        <dl class="business-metrics mb-3">
            <div>
                <dt>Doanh thu</dt>
                <dd>{{ $money($summary['revenue']) }}</dd>
                <small>{{ $summary['order_count'] }} đơn hoàn thành</small>
            </div>
            <div>
                <dt>Giá vốn hàng bán</dt>
                <dd>{{ $money($summary['cost']) }}</dd>
            </div>
            <div>
                <dt>Lợi nhuận gộp</dt>
                <dd>{{ $money($summary['gross_profit']) }}</dd>
            </div>
        </dl>
        @if ($summary['missing_cost_orders'] > 0)
            <p class="alert alert-warning mb-0">
                Có {{ $summary['missing_cost_orders'] }} trong {{ $summary['order_count'] }} đơn hoàn thành thiếu giá vốn.
                @if ($summary['priced_orders'] > 0)
                    Giá vốn và lợi nhuận gộp chỉ tính trên {{ $summary['priced_orders'] }} đơn có đủ giá vốn.
                @endif
                Dấu — cho biết chưa có số liệu để tính.
            </p>
        @endif
    </section>

    @if ($salesPeriods !== [])
        <div class="mb-4">
            @include('admin.revenue.chart', [
                'chartId' => 'profit-chart',
                'chartTitle' => 'Doanh thu, giá vốn và lợi nhuận gộp',
                'periods' => $salesPeriods,
                'series' => [
                    'revenue' => ['Doanh thu', 'sales'],
                    'cost' => ['Giá vốn', 'cost'],
                    'gross_profit' => ['Lợi nhuận gộp', 'profit'],
                ],
            ])
        </div>

        <section class="mb-4" aria-labelledby="business-table-title">
            <h2 id="business-table-title" class="h5 mb-2 business-report-heading">Số liệu theo {{ $group === 'month' ? 'tháng' : 'ngày' }}</h2>
            <p class="text-body-secondary small">
                Tính theo ngày hoàn thành đơn, giờ Việt Nam. Lợi nhuận gộp bằng doanh thu trừ giá vốn hàng bán.
            </p>
            <div class="table-responsive" tabindex="0" role="region" aria-labelledby="business-table-title">
                <table class="table table-sm align-middle business-report-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">{{ $group === 'month' ? 'Tháng' : 'Ngày' }}</th>
                            <th scope="col" class="text-end">Đơn hoàn thành</th>
                            <th scope="col" class="text-end">Doanh thu</th>
                            <th scope="col" class="text-end">Giá vốn hàng bán</th>
                            <th scope="col" class="text-end">Lợi nhuận gộp</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($salesPeriods as $key => $period)
                            <tr>
                                <th scope="row">{{ $periodLabel($key) }}</th>
                                <td class="text-end">
                                    {{ $period['order_count'] }}
                                    @if ($period['missing_cost_orders'] > 0)
                                        <small class="d-block text-body-secondary">{{ $period['missing_cost_orders'] }} thiếu giá vốn</small>
                                    @endif
                                </td>
                                @foreach (['revenue', 'cost', 'gross_profit'] as $metric)
                                    <td class="text-end">{{ $money($period[$metric]) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @include('admin.revenue.cash')
@endsection
