<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $invoice->number }}</title>
<style>
    body { font-family: plex, 'IBM Plex Sans Arabic', sans-serif; color: #1c1917; font-size: 10.5pt; margin: 0; }
    .wrap { max-width: 760px; margin: 0 auto; padding: {{ $pdf ? '0' : '24px 16px' }}; }
    .ar { font-family: plex, 'IBM Plex Sans Arabic', sans-serif; {{ $pdf ? '' : 'direction: rtl;' }} }
    .muted { color: #6b645c; }
    h1 { font-size: 16pt; margin: 0 0 4px; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .lines th { text-align: left; font-size: 8.5pt; color: #6b645c; border-bottom: 1px solid #d6d0c7; padding: 6px 4px; font-weight: normal; }
    .lines td { padding: 6px 4px; border-bottom: 1px solid #ece7df; vertical-align: top; }
    .num { text-align: right; white-space: nowrap; }
    .totals td { padding: 3px 4px; }
    .grand td { font-weight: bold; font-size: 12pt; border-top: 1px solid #1c1917; padding-top: 6px; }
    .badge { display: inline-block; padding: 2px 8px; border: 1px solid #b08d57; color: #8a6a37; border-radius: 10px; font-size: 8.5pt; }
</style>
</head>
<body>
<div class="wrap">
    <table class="head">
        <tr>
            <td style="width: 60%">
                <h1>{{ $tr($seller['name'] ?? [], 'en') }} · <span class="ar">{{ $tr($seller['name'] ?? [], 'ar') }}</span></h1>
                @if (! empty($seller['legal_name']))<div>{{ $seller['legal_name'] }}</div>@endif
                <div class="muted">{{ $tr($seller['branch'] ?? [], 'en') }} · <span class="ar">{{ $tr($seller['branch'] ?? [], 'ar') }}</span></div>
                @if ($tr($seller['address'] ?? [], 'en') !== '')<div class="muted">{{ $tr($seller['address'] ?? [], 'en') }}</div>@endif
                @if (! empty($seller['phone']))<div class="muted" dir="ltr">{{ $seller['phone'] }}</div>@endif
                @if (! empty($seller['tax_number']))<div>{!! $l('tax_no') !!}: <span dir="ltr">{{ $seller['tax_number'] }}</span></div>@endif
            </td>
            <td style="width: 40%; text-align: right">
                <div class="badge">{!! $l($title) !!}</div>
                <div style="margin-top: 6px">{!! $l('number') !!}: <b dir="ltr">{{ $invoice->number }}</b></div>
                <div>{!! $l('date') !!}: <span dir="ltr">{{ $issued }}</span></div>
                @if ($original)<div>{!! $l('of') !!}: <span dir="ltr">{{ $original }}</span></div>@endif
                @if ($customer)<div style="margin-top: 6px">{!! $l('customer') !!}: {{ $customer['name'] }}</div>@endif
            </td>
        </tr>
    </table>

    <table class="lines" style="margin-top: 18px">
        <thead>
            <tr><th>{!! $l('item') !!}</th><th class="num">{!! $l('qty') !!}</th><th class="num">{!! $l('price') !!}</th><th class="num">{!! $l('amount') !!}</th></tr>
        </thead>
        <tbody>
        @foreach ($lines as $line)
            <tr>
                <td>
                    {{ $tr($line['name'], 'en') }} · <span class="ar">{{ $tr($line['name'], 'ar') }}</span>
                    @if (! empty($line['barber']))<div class="muted" style="font-size: 8.5pt">{!! $l('barber') !!}: {{ $tr($line['barber'], 'en') }}</div>@endif
                    @if ($line['discount_fmt'])<div class="muted" style="font-size: 8.5pt">{!! $l('discount') !!}: <span dir="ltr">{{ $line['discount_fmt'] }}</span></div>@endif
                </td>
                <td class="num">{{ $line['quantity'] }}</td>
                <td class="num" dir="ltr">{{ $line['unit_fmt'] }}</td>
                <td class="num" dir="ltr">{{ $line['total_fmt'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table style="margin-top: 12px">
        <tr>
            <td style="width: 50%; vertical-align: bottom">
                <img src="{{ $qr }}" width="110" height="110" alt="QR">
                <div class="muted" style="font-size: 8pt">{!! $l('qr') !!}</div>
            </td>
            <td style="width: 50%">
                <table class="totals">
                    <tr><td>{!! $l('subtotal') !!}</td><td class="num" dir="ltr">{{ $totals['subtotal'] }}</td></tr>
                    @if ($totals['discount'])<tr><td>{!! $l('discount') !!}</td><td class="num" dir="ltr">{{ $totals['discount'] }}</td></tr>@endif
                    @if ($totals['tax'])<tr><td>{!! $l('vat') !!} {{ $tax_rate }}%@if ($includes_tax) ({!! $l('vat_incl') !!})@endif</td><td class="num" dir="ltr">{{ $totals['tax'] }}</td></tr>@endif
                    @if ($totals['tip'])<tr><td>{!! $l('tip') !!}</td><td class="num" dir="ltr">{{ $totals['tip'] }}</td></tr>@endif
                    <tr class="grand"><td>{!! $l('total') !!}</td><td class="num" dir="ltr">{{ $totals['total'] }}</td></tr>
                    @foreach ($payments as $p)
                        <tr><td class="muted">{{ $tr($p['method'], 'en') }} · <span class="ar">{{ $tr($p['method'], 'ar') }}</span></td><td class="num muted" dir="ltr">{{ $p['amount'] }}</td></tr>
                        @if ($p['change'])<tr><td class="muted">{!! $l('tendered') !!} / {!! $l('change') !!}</td><td class="num muted" dir="ltr">{{ $p['tendered'] }} / {{ $p['change'] }}</td></tr>@endif
                    @endforeach
                </table>
            </td>
        </tr>
    </table>
    @if ($reason)<p class="muted">{!! $l('reason') !!}: {{ $reason }}</p>@endif
    <p class="muted" style="text-align: center; margin-top: 24px">{!! $l('thanks') !!}</p>
</div>
</body>
</html>
