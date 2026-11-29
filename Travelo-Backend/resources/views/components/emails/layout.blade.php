@props([
    'title',
    'preheader' => '',
    'headline' => null,
    'eyebrow' => null,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#FFF9F7;font-family:'Nunito Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#493747;">
<div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">
    {{ $preheader }}
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF9F7;padding:32px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#FFFFFF;border:1px solid #E7D9DF;border-radius:24px;overflow:hidden;">
                <tr>
                    <td style="background:#A95372;padding:30px 28px;text-align:center;">
                        <div style="font-family:'Nunito',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:26px;font-weight:800;color:#FFFFFF;letter-spacing:.5px;">
                            Travelo
                        </div>
                        @if ($eyebrow)
                            <p style="margin:14px 0 4px;color:#F9E7ED;font-size:12px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;">
                                {{ $eyebrow }}
                            </p>
                        @endif
                        <h1 style="margin:8px 0 0;color:#FFFFFF;font-family:'Nunito',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:22px;line-height:1.3;font-weight:700;">
                            {{ $headline ?? $title }}
                        </h1>
                    </td>
                </tr>

                <tr>
                    <td style="padding:30px 28px;color:#493747;font-size:14px;line-height:1.7;">
                        {{ $slot }}
                    </td>
                </tr>

                <tr>
                    <td style="background:#F9E7ED;padding:18px 28px;text-align:center;">
                        <p style="margin:0;color:#6E5A68;font-size:12px;line-height:1.6;">
                            {{ __('travelo.emails.footer', ['year' => date('Y')]) }}
                        </p>
                        <p style="margin:6px 0 0;color:#6E5A68;font-size:11px;line-height:1.6;">
                            <a href="{{ url('/terms') }}" style="color:#A95372;text-decoration:none;">{{ __('legal.common.terms_link') }}</a>
                            <span style="color:#B49AA6;">·</span>
                            <a href="{{ url('/privacy') }}" style="color:#A95372;text-decoration:none;">{{ __('legal.common.privacy_link') }}</a>
                        </p>
                    </td>
                </tr>
            </table>

            <p style="max-width:520px;margin:16px auto 0;color:#8A7783;font-size:11px;line-height:1.6;text-align:center;">
                {{ __('travelo.emails.disclaimer') }}
            </p>
        </td>
    </tr>
</table>
</body>
</html>
