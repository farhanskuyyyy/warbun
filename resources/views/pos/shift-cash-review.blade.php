@php
    $formatCash = fn (int $cents) => \App\Support\Money::format(\App\Support\Money::decimal($cents));
    $varianceLabel = match (true) {
        $summary['variance'] < 0 => __('Cash short'),
        $summary['variance'] > 0 => __('Cash over'),
        default => __('Cash matches'),
    };
@endphp

<input type="hidden" name="shift_review" value="{{ $token }}">
<h2 class="pos-section-title" tabindex="-1" data-pos-shift-review-title>{{ __('Cash summary') }}</h2>
<div class="pos-shift-ledger">
    <dl>
        <div><dt>{{ __('Opening cash') }}</dt><dd>{{ $formatCash($summary['opening']) }}</dd></div>
        <div><dt>{{ __('Cash received') }}</dt><dd>{{ $formatCash($summary['cash']) }}</dd></div>
        <div><dt>{{ __('Cash refunds') }}</dt><dd>{{ $formatCash(-$summary['refund']) }}</dd></div>
        <div class="pos-shift-ledger-total"><dt>{{ __('Expected cash') }}</dt><dd>{{ $formatCash($summary['expected']) }}</dd></div>
    </dl>
    <dl>
        <div><dt>{{ __('Actual cash') }}</dt><dd>{{ $formatCash($summary['actual']) }}</dd></div>
        <div class="pos-shift-ledger-total"><dt>{{ $varianceLabel }}</dt><dd>{{ $formatCash(abs($summary['variance'])) }}</dd></div>
    </dl>
</div>
