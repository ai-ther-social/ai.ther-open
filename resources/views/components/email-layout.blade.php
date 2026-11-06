@props([
    'title',
    'heading' => null,
    'previewText' => '',
    'locale' => app()->getLocale(),
    'manageNotifications' => true,
])
@php($direction = \App\Enums\Workspace\ContentLanguage::tryFrom($locale)?->direction() ?? 'ltr')
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#FAF7F1;color:#3A2444;font-family:Inter,Arial,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $previewText }}</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background:#FAF7F1;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;">
                    <tr>
                        <td style="padding:0 4px 18px;">
                            <a href="{{ route('home') }}" style="display:inline-block;text-decoration:none;color:#4A1942;">
                                <img src="{{ asset('/images/aither/logo-email.png') }}" width="132" alt="ai.ther" style="display:block;width:132px;height:auto;border:0;">
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 6px 6px 0;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background:#3A2444;border:2px solid #3A2444;border-radius:18px;">
                                <tr>
                                    <td>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;transform:translate(-6px,-6px);background:#FFFDF9;border:2px solid #3A2444;border-radius:16px;">
                                            <tr>
                                                <td style="padding:14px 28px;background:#F1C7D8;border-bottom:2px solid #3A2444;border-radius:14px 14px 0 0;font-size:12px;line-height:18px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;">
                                                    ✦ ai.ther · {{ __('mail.brand.messenger', [], $locale) }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td align="{{ $direction === 'rtl' ? 'right' : 'left' }}" style="padding:32px 28px 34px;">
                                                    <h1 style="margin:0 0 22px;font-family:'Arial Rounded MT Bold',Nunito,Arial,sans-serif;font-size:32px;line-height:38px;letter-spacing:-0.8px;color:#3A2444;">{{ $heading ?? $title }}</h1>
                                                    {{ $slot }}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px 28px 0;font-size:13px;line-height:21px;color:#6B5B70;">
                            <p style="margin:0 0 4px;">{{ __('mail.layout.tagline', ['brand' => 'ai.ther'], $locale) }}</p>
                            {{ __('mail.layout.signoff', [], $locale) }}<br>
                            <strong style="color:#3A2444;">{{ __('mail.layout.team', [], $locale) }}</strong>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 4px 0;text-align:center;font-size:12px;line-height:20px;color:#6B5B70;">
                            @if($manageNotifications)
                                <a href="{{ route('app.notifications.preferences') }}" style="color:#4A1942;text-decoration:underline;">{{ __('mail.layout.manage_notifications', [], $locale) }}</a>
                                <span aria-hidden="true"> · </span>
                            @endif
                            <a href="{{ route('home') }}" style="color:#4A1942;text-decoration:underline;">ai.ther</a>
                            <br>
                            {{ __('mail.brand.footer', ['year' => date('Y')], $locale) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
