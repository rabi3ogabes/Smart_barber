<!doctype html>
<html lang="{{ $lang }}" dir="{{ $dir }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $heading }}</title></head>
<body style="margin:0;padding:24px;background:#F7F5F1;font-family:Inter,'IBM Plex Sans Arabic',Arial,sans-serif;color:#1A1A1C;">
    <table role="presentation" width="100%" style="max-width:560px;margin:0 auto;background:#FFFFFF;border-radius:12px;" dir="{{ $dir }}">
        <tr><td style="padding:24px;text-align:start;">
            <h1 style="font-size:20px;margin:0 0 12px;">{{ $heading }}</h1>
            <p style="font-size:15px;line-height:1.6;margin:0 0 16px;white-space:pre-line;">{{ $text }}</p>
            @if ($link)
                <a href="{{ $link }}" style="display:inline-block;padding:10px 18px;background:#1A1A1C;color:#F7F5F1;border-radius:8px;text-decoration:none;">{{ __('notifications.open', [], $lang) }}</a>
            @endif
        </td></tr>
    </table>
</body>
</html>
