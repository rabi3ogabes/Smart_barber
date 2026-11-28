<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $invoice->number }}</title>
<style>
    @if (! $pdf) @page { size: 80mm auto; margin: 3mm; } @endif
    body { font-family: plex, 'IBM Plex Sans Arabic', monospace, sans-serif; color: #000; font-size: 8.5pt; margin: 0; }
    .wrap { width: {{ $pdf ? 'auto' : '72mm' }}; margin: 0 auto; padding: {{ $pdf ? '0' : '8px 0' }}; }
    .c { text-align: center; }
    .ar { {{ $pdf ? '' : 'direction: rtl;' }} }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 1px 0; vertical-align: top; }
    .num { text-align: right; white-space: nowrap; }
    .rule { border-top: 1px dashed #000; margin: 4px 0; }
    .big td { font-size: 11pt; font-weight: bold; }
</style>
</head>
<body>
<div class="wrap">
    <div class="c"><b>{{ $tr($seller['name'] ?? [], 'en') }}</b><br><span class="ar">{{ $tr($seller['name'] ?? [], 'ar') }}</span></div>
    <div class="c">{{ $tr($seller['branch'] ?? [], 'en') }}@if (! empty($seller['phone'])) · <span dir="ltr">{{ $seller['phone'] }}</span>@endif</div>
    @if (! empty($seller['tax_number']))<div class="c">{!! $l('tax_no') !!}: {{ $seller['tax_number'] }}</div>@endif
    <div class="rule"></div>
    <div class="c"><b>{!! $l($title) !!}</b></div>
    <div class="c" dir="ltr">{{ $invoice->number }} · {{ $issued }}</div>
    @if ($original)<div class="c">{!! $l('of') !!}: {{ $original }}</div>@endif
    @if ($customer)<div class="c">{{ $customer['name'] }}</div>@endif
    <div class="rule"></div>
    <table>
        @foreach ($lines as $line)
            <tr><td colspan="2">{{ $tr($line['name'], 'en') }} <span class="ar">{{ $tr($line['name'], 'ar') }}</span></td></tr>
            <tr><td dir="ltr">{{ $line['quantity'] }} × {{ $line['unit_fmt'] }}@if ($line['discount_fmt']) ({{ $line['discount_fmt'] }})@endif</td><td class="num" dir="ltr">{{ $line['total_fmt'] }}</td></tr>
        @endforeach
    </table>
    <div class="rule"></div>
    <table>
        <tr><td>{!! $l('subtotal') !!}</td><td class="num" dir="ltr">{{ $totals['subtotal'] }}</td></tr>
        @if ($totals['discount'])<tr><td>{!! $l('discount') !!}</td><td class="num" dir="ltr">{{ $totals['discount'] }}</td></tr>@endif
        @if ($totals['tax'])<tr><td>{!! $l('vat') !!} {{ $tax_rate }}%</td><td class="num" dir="ltr">{{ $totals['tax'] }}</td></tr>@endif
        @if ($totals['tip'])<tr><td>{!! $l('tip') !!}</td><td class="num" dir="ltr">{{ $totals['tip'] }}</td></tr>@endif
        <tr class="big"><td>{!! $l('total') !!}</td><td class="num" dir="ltr">{{ $totals['total'] }}</td></tr>
        @foreach ($payments as $p)
            <tr><td>{{ $tr($p['method'], 'en') }}</td><td class="num" dir="ltr">{{ $p['amount'] }}</td></tr>
            @if ($p['change'])<tr><td>{!! $l('change') !!}</td><td class="num" dir="ltr">{{ $p['change'] }}</td></tr>@endif
        @endforeach
    </table>
    <div class="rule"></div>
    <div class="c"><img src="{{ $qr }}" width="90" height="90" alt="QR"></div>
    <div class="c">{!! $l('thanks') !!}</div>
</div>
</body>
</html>
