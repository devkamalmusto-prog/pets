@php($rtl = app()->getLocale() === 'ar')
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<body style="margin:0;padding:24px;background:#f8f4ff;color:#2a0b45;font:16px/1.7 Tahoma,Arial,sans-serif">
<table role="presentation" width="100%" style="max-width:520px;margin:auto;background:#fff;border-radius:22px;border:1px solid #e3d6f0">
    <tr><td style="padding:22px 26px;background:#3e0a69;border-radius:22px 22px 0 0;color:#fff;font-size:22px;font-weight:bold">{{ __('shared::messages.brand') }}</td></tr>
    <tr>
        <td style="padding:26px">
            <h1 style="margin:0 0 10px;font-size:20px">{{ $title }}</h1>
            <p style="margin:0">{{ $text }}</p>
            @isset($code)
                <p dir="ltr" style="margin:22px 0 0;padding:16px;background:#efe3fa;border-radius:14px;color:#3e0a69;font-size:32px;font-weight:bold;letter-spacing:8px;text-align:center">{{ $code }}</p>
            @endisset
            @isset($link)
                <p style="margin:22px 0 0"><a href="{{ $link }}" style="display:inline-block;padding:12px 22px;background:#3e0a69;border-radius:14px;color:#fff;font-weight:bold;text-decoration:none">{{ __('shared::messages.open') }}</a></p>
            @endisset
        </td>
    </tr>
</table>
</body>
</html>
