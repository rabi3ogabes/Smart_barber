<!doctype html>
<html><body style="font-family: sans-serif; color: #1c1917">
<p>{{ $salonName['en'] ?? '' }} — invoice <b>{{ $number }}</b> ({{ $total }}).</p>
<p dir="rtl">{{ $salonName['ar'] ?? '' }} — فاتورة رقم <b>{{ $number }}</b> ({{ $total }}).</p>
<p><a href="{{ $url }}">View invoice · عرض الفاتورة</a></p>
<p style="color: #6b645c; font-size: 12px">This link expires in 30 days. · تنتهي صلاحية هذا الرابط بعد 30 يومًا.</p>
</body></html>
