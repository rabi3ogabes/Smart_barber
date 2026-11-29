<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $number }}</title>
<style>
    body { font-family: plex, 'IBM Plex Sans Arabic', sans-serif; color: #1c1917; font-size: 10pt; margin: 0; }
    .muted { color: #6b645c; }
    h1 { font-size: 16pt; margin: 0 0 4px; }
    table { width: 100%; border-collapse: collapse; }
    .lines th { text-align: left; font-size: 8.5pt; color: #6b645c; border-bottom: 1px solid #d6d0c7; padding: 5px 4px; font-weight: normal; }
    .lines td { padding: 6px 4px; border-bottom: 1px solid #ece7df; }
    .num { text-align: right; white-space: nowrap; }
    .totals td { padding: 3px 4px; }
    .grand td { font-weight: bold; font-size: 12pt; border-top: 1px solid #1c1917; padding-top: 6px; }
    .badge { display: inline-block; padding: 2px 8px; border: 1px solid #b08d57; color: #8a6a37; border-radius: 10px; font-size: 8.5pt; }
</style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 55%">
                <h1>Smart Barber · سمارت باربر</h1>
                <div>{{ $en('title') }} · {{ $ar('title') }}</div>
                <div class="muted">{{ $support }}</div>
            </td>
            <td style="width: 45%; text-align: right">
                <div class="badge">{{ $en('status.'.$i['status']) }} · {{ $ar('status.'.$i['status']) }}</div>
                <div style="margin-top: 6px">{{ $en('number') }} · {{ $ar('number') }}: <b dir="ltr">{{ $number }}</b></div>
                <div>{{ $en('issued') }} · {{ $ar('issued') }}: <span dir="ltr">{{ $issued }}</span></div>
                <div>{{ $en('due') }} · {{ $ar('due') }}: <span dir="ltr">{{ $due }}</span></div>
                @if ($from)<div>{{ $en('period') }} · {{ $ar('period') }}: <span dir="ltr">{{ $from }} – {{ $to }}</span></div>@endif
            </td>
        </tr>
    </table>

    <div style="margin-top: 14px" class="muted">{{ $en('billed_to') }} · {{ $ar('billed_to') }}</div>
    <div><b>{{ $salon['en'] ?? '' }}</b> · {{ $salon['ar'] ?? '' }}@if ($legal) — {{ $legal }}@endif</div>

    <table class="lines" style="margin-top: 14px">
        <thead><tr><th>{{ $en('description') }} · {{ $ar('description') }}</th><th class="num">{{ $en('amount') }} · {{ $ar('amount') }}</th></tr></thead>
        <tbody>
        @foreach ($i['lines'] as $line)
            <tr>
                <td>{{ $line['description']['en'] ?? '' }}<br><span class="muted">{{ $line['description']['ar'] ?? '' }}</span></td>
                <td class="num" dir="ltr">{{ $line['amount']['formatted'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top: 10px; width: 55%; margin-left: 45%">
        <tr><td>{{ $en('subtotal') }} · {{ $ar('subtotal') }}</td><td class="num" dir="ltr">{{ $i['subtotal']['formatted'] }}</td></tr>
        @if ($i['discount']['amount'] > 0)<tr><td>{{ $en('discount') }} · {{ $ar('discount') }}</td><td class="num" dir="ltr">−{{ $i['discount']['formatted'] }}</td></tr>@endif
        @if ($i['tax']['amount'] > 0)<tr><td>{{ $en('tax') }} · {{ $ar('tax') }} ({{ number_format($i['tax_rate_bp'] / 100, 2) }}%)</td><td class="num" dir="ltr">{{ $i['tax']['formatted'] }}</td></tr>@endif
        @if ($i['credit']['amount'] > 0)<tr><td>{{ $en('credit') }} · {{ $ar('credit') }}</td><td class="num" dir="ltr">−{{ $i['credit']['formatted'] }}</td></tr>@endif
        <tr class="grand"><td>{{ $en('total') }} · {{ $ar('total') }}</td><td class="num" dir="ltr">{{ $i['total']['formatted'] }}</td></tr>
    </table>
</body>
</html>
