@use('App\Enums\User\Locale')
@php
$resolvedLocale = $locale ?? app()->getLocale();
$direction = Locale::tryFrom($resolvedLocale)?->direction() ?? 'ltr';
$formattedAmount = $refundRequest->amount_cents > 0
    ? strtoupper($refundRequest->currency).' '.number_format($refundRequest->amount_cents / 100, 2, '.', ',')
    : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $resolvedLocale) }}" dir="{{ $direction }}" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
  <meta charset="utf-8">
  <meta name="x-apple-disable-message-reformatting">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no">
  <meta name="color-scheme" content="light">
  <meta name="supported-color-schemes" content="light">
  @if(isset($title))
  <title>{{ $title }}</title>
  @endif
  <style>
    @media (max-width: 600px) {
      .sm-p-6 {
        padding: 24px !important;
      }
    }
  </style>
</head>
<body style="margin: 0; width: 100%; background-color: #faf7f1; padding: 0; -webkit-font-smoothing: antialiased; word-break: break-word;">
  @if(isset($previewText))
  <div style="display: none;">
    {{ $previewText }}
  </div>
  @endif
  <div role="article" aria-roledescription="email" aria-label="{{ $title }}" lang="{{ str_replace('_', '-', $resolvedLocale) }}">
    <table role="presentation" style="width: 100%; background-color: #faf7f1; font-family: Inter, Arial, Helvetica, sans-serif;" cellpadding="0" cellspacing="0">
      <tr>
        <td align="center" style="padding-left: 16px; padding-right: 16px;">
          <table role="presentation" align="center" style="width: 100%; max-width: 552px;" cellpadding="0" cellspacing="0">
            <tr>
              <td style="padding-top: 32px; padding-bottom: 24px; text-align: center;">
                <a href="https://ai.ther.social" target="_blank" style="text-decoration: none; color: #3a2444; font-family: Fredoka, Inter, Arial, Helvetica, sans-serif; font-size: 24px; font-weight: 700; letter-spacing: -0.04em;">
                  ai.ther
                </a>
              </td>
            </tr>
            <tr>
              <td align="{{ $direction === 'rtl' ? 'right' : 'left' }}" class="sm-p-6" style="border-radius: 12px; border: 2px solid #3a2444; background-color: #fffdf9; box-shadow: 4px 4px 0 0 #3a2444; padding: 32px; font-size: 16px; line-height: 24px; color: #3a2444;">
                <h1 style="margin: 0 0 16px; font-family: Fredoka, Inter, Arial, Helvetica, sans-serif; font-size: 24px; font-weight: 600; line-height: 32px; color: #3a2444;">
                  {{ $title }}
                </h1>
                <p style="margin: 0 0 18px; font-size: 15px; line-height: 24px; color: #6d5d6d;">
                  {{ __('billing.refunds.mail.confirmation_body', [], $resolvedLocale) }}
                </p>
                <div style="margin: 20px 0; border-radius: 12px; border: 2px solid #3a2444; background-color: #f3e3a4; padding: 16px 20px;">
                  <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #3a2444;">
                    {{ __('billing.refunds.mail.protocol_label', [], $resolvedLocale) }}
                  </div>
                  <div style="margin-top: 4px; font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 22px; font-weight: 700; color: #3a2444;">
                    {{ $refundRequest->protocol }}
                  </div>
                </div>
                <table role="presentation" style="width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; color: #3a2444;">
                  <tr>
                    <td style="padding: 6px 0; color: #6d5d6d;">{{ __('billing.refunds.mail.status_label', [], $resolvedLocale) }}</td>
                    <td style="padding: 6px 0; font-weight: 600; text-align: right;">{{ $refundRequest->status->label() }}</td>
                  </tr>
                  @if($formattedAmount)
                  <tr>
                    <td style="padding: 6px 0; color: #6d5d6d;">{{ __('billing.refunds.mail.amount_label', [], $resolvedLocale) }}</td>
                    <td style="padding: 6px 0; font-weight: 600; text-align: right;">{{ $formattedAmount }}</td>
                  </tr>
                  @endif
                </table>
                <p style="margin: 18px 0 0; font-size: 13px; line-height: 21px; color: #6d5d6d;">
                  {{ __('billing.refunds.mail.confirmation_footer', [], $resolvedLocale) }}
                </p>
              </td>
            </tr>
            <tr>
              <td align="center" style="padding: 24px; text-align: center; font-size: 12px; line-height: 20px; color: #6d5d6d;">
                <p style="margin: 0;">&copy; {{ date('Y') }} ai.ther</p>
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </table>
  </div>
</body>
</html>
