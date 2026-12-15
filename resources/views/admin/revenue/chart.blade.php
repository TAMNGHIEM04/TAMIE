@php
    $values = [0];
    foreach ($periods as $period) {
        foreach (array_keys($series) as $metric) {
            if ($period[$metric] !== null) {
                $values[] = (float) $period[$metric];
            }
        }
    }
    $maximum = max($values);
    $minimum = min($values);
    if ($maximum === $minimum) {
        $maximum = 1;
    }
    $range = $maximum - $minimum;
    $zero = 100 * $maximum / $range;
@endphp

<section class="business-chart" aria-labelledby="{{ $chartId }}-title">
    <h2 id="{{ $chartId }}-title" class="h6 mb-3 business-report-heading">{{ $chartTitle }}</h2>
    <ul class="business-chart-legend">
        @foreach ($series as [$label, $color])
            <li><span class="business-color-{{ $color }}" aria-hidden="true"></span>{{ $label }}</li>
        @endforeach
    </ul>

    <div class="business-chart-scroll" tabindex="0" role="region" aria-label="{{ $chartTitle }}">
        <div class="business-chart-grid">
            <div class="business-chart-scale" aria-hidden="true">
                @if (max($values) > 0)
                    <span style="top: 0">{{ $money($maximum) }}</span>
                @endif
                <span style="top: {{ $zero }}%">0 ₫</span>
                @if ($minimum < 0)
                    <span style="top: 100%">{{ $money($minimum) }}</span>
                @endif
            </div>
            <div class="business-chart-periods">
                @foreach ($periods as $key => $period)
                    <div class="business-chart-period">
                        <div class="business-chart-plot" style="--zero: {{ $zero }}%">
                            @foreach ($series as $metric => [$label, $color])
                                @php
                                    $value = $period[$metric];
                                    $height = 100 * abs((float) $value) / $range;
                                    $top = $value > 0 ? max(0, $zero - $height) : $zero;
                                @endphp
                                <div class="business-chart-slot">
                                    @if ($value !== null)
                                        <span class="business-chart-bar business-color-{{ $color }}"
                                              style="top: {{ $top }}%; height: {{ $height }}%"
                                              title="{{ $periodLabel($key) }} · {{ $label }} {{ $money($value) }}"></span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <small title="{{ $periodLabel($key) }}">{{ $group === 'month' ? $periodLabel($key) : substr($periodLabel($key), 0, 5) }}</small>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
