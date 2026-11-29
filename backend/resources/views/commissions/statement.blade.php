<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    body { font-family: plex, 'IBM Plex Sans Arabic', sans-serif; color: #1c1917; font-size: 10pt; margin: 0; }
    .muted { color: #6b645c; }
    h1 { font-size: 15pt; margin: 0 0 4px; }
    table { width: 100%; border-collapse: collapse; }
    .lines th { text-align: left; font-size: 8.5pt; color: #6b645c; border-bottom: 1px solid #d6d0c7; padding: 5px 4px; font-weight: normal; }
    .lines td { padding: 5px 4px; border-bottom: 1px solid #ece7df; }
    .num { text-align: right; white-space: nowrap; }
    .totals td { padding: 3px 4px; }
    .grand td { font-weight: bold; font-size: 12pt; border-top: 1px solid #1c1917; padding-top: 6px; }
    .badge { display: inline-block; padding: 2px 8px; border: 1px solid #b08d57; color: #8a6a37; border-radius: 10px; font-size: 8.5pt; }
</style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 60%">
                <h1>{{ $salon['en'] ?? '' }} · <span>{{ $salon['ar'] ?? '' }}</span></h1>
                <div>Commission statement · كشف العمولات</div>
                <div class="muted">{{ $barber['en'] ?? '' }} · {{ $barber['ar'] ?? '' }}</div>
            </td>
            <td style="width: 40%; text-align: right">
                <div class="badge">{{ $locked ? 'Approved · معتمد' : 'Draft · مسودة' }}</div>
                <div style="margin-top: 6px">Period · الفترة: <b dir="ltr">{{ $s['period']['from'] }} – {{ $s['period']['to'] }}</b></div>
                @if ($s['approved_at'])<div class="muted">Approved · اعتُمد: <span dir="ltr">{{ $approved }}</span></div>@endif
            </td>
        </tr>
    </table>

    <table class="lines" style="margin-top: 16px">
        <thead><tr><th>Date · التاريخ</th><th>Item · البند</th><th>Kind · النوع</th><th class="num">Qty · الكمية</th><th class="num">Sale · المبيع</th><th class="num">Commission · العمولة</th></tr></thead>
        <tbody>
        @foreach ($s['lines'] as $line)
            <tr>
                <td dir="ltr">{{ $line['date'] }}</td>
                <td>{{ $line['item_en'] }}@if ($line['item_ar'] && $line['item_ar'] !== $line['item_en']) · {{ $line['item_ar'] }}@endif @if ($line['type'] === 'reverse')<span class="muted">(refund · استرداد)</span>@endif</td>
                <td>{{ $kinds[$line['kind']] ?? $line['kind'] }}</td>
                <td class="num" dir="ltr">{{ $line['quantity'] }}</td>
                <td class="num" dir="ltr">{{ $line['base']['formatted'] }}</td>
                <td class="num" dir="ltr">{{ $line['commission']['formatted'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top: 14px; width: 55%; margin-left: 45%">
        <tr><td>Services · الخدمات</td><td class="num" dir="ltr">{{ $s['services']['formatted'] }}</td></tr>
        <tr><td>Products · المنتجات</td><td class="num" dir="ltr">{{ $s['products']['formatted'] }}</td></tr>
        <tr><td>Tips · الإكراميات</td><td class="num" dir="ltr">{{ $s['tips']['formatted'] }}</td></tr>
        @foreach ($s['deduction_items'] as $d)
            <tr><td>Deduction · خصم: {{ $d['reason'] }}</td><td class="num" dir="ltr">−{{ $d['amount']['formatted'] }}</td></tr>
        @endforeach
        <tr class="grand"><td>Total · الإجمالي</td><td class="num" dir="ltr">{{ $s['total']['formatted'] }}</td></tr>
    </table>
</body>
</html>
