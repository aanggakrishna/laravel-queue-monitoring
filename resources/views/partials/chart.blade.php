{{-- Expects $series: list of ['bucket' => Carbon, 'processed' => int, 'failed' => int]. Optional $axisFormat. --}}
@php
    $count = max(1, count($series));
    $peak = max(1, collect($series)->max(fn ($point) => $point['processed'] + $point['failed']));
    $barWidth = 10;
    $gap = $count > 120 ? 1 : 2;
    $height = 100;
    $axisFormat ??= 'H:i';
    $timezone = config('app.timezone');
@endphp
<svg class="qm-chart" viewBox="0 0 {{ $count * $barWidth }} {{ $height }}" preserveAspectRatio="none" role="img" aria-label="Jobs processed and failed per interval, peak {{ $peak }}">
    @foreach($series as $index => $point)
        @php
            $x = $index * $barWidth;
            $okHeight = $point['processed'] / $peak * ($height - 4);
            $failedHeight = $point['failed'] / $peak * ($height - 4);
            $label = $point['bucket']->setTimezone($timezone)->format($axisFormat).' · '.$point['processed'].' processed, '.$point['failed'].' failed';
        @endphp
        <g>
            <title>{{ $label }}</title>
            @if($point['processed'] === 0 && $point['failed'] === 0)
                <rect class="qm-chart__empty" x="{{ $x }}" y="{{ $height - 2 }}" width="{{ $barWidth - $gap }}" height="2"></rect>
            @else
                <rect class="qm-chart__ok" x="{{ $x }}" y="{{ round($height - $okHeight - $failedHeight, 2) }}" width="{{ $barWidth - $gap }}" height="{{ round($okHeight, 2) }}"></rect>
                <rect class="qm-chart__failed" x="{{ $x }}" y="{{ round($height - $failedHeight, 2) }}" width="{{ $barWidth - $gap }}" height="{{ round($failedHeight, 2) }}"></rect>
            @endif
        </g>
    @endforeach
</svg>
@if($series !== [])
    <div class="qm-chart-axis">
        <span>{{ $series[0]['bucket']->setTimezone($timezone)->format($axisFormat) }}</span>
        <span>peak {{ $fmt->number($peak) }} / bar</span>
        <span>{{ end($series)['bucket']->setTimezone($timezone)->format($axisFormat) }}</span>
    </div>
@endif
<div class="qm-chart-legend"><span>Processed</span><span class="is-failed">Failed</span></div>
