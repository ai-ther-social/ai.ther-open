@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :heading="__('mail.post_published.heading', [], $locale)" :preview-text="$previewText" :locale="$locale">
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{{ __('mail.post_published.body', ['workspace' => $workspaceName], $locale) }}</p>
    <x-email-note tone="lavender">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td style="width:44px;vertical-align:middle;">
                    @if($publication['platform'])
                        <img src="{{ asset('images/accounts/'.$publication['platform']->network().'.png') }}" width="32" height="32" alt="" style="display:block;width:32px;height:32px;border:0;border-radius:8px;">
                    @endif
                </td>
                <td style="vertical-align:middle;">
                    <p style="margin:0;font-size:16px;font-weight:700;line-height:20px;color:#3A2444;">{{ $publication['accountName'] }}</p>
                    @if($publication['platform'] && $publication['accountName'] !== $publication['platform']->label())
                        <p style="margin:2px 0 0;font-size:13px;line-height:18px;color:#6B5B70;">{{ $publication['platform']->label() }}</p>
                    @endif
                </td>
            </tr>
        </table>
        @if($postPreview['text'] !== '')
            <p style="white-space:pre-line;margin:20px 0 0;font-size:15px;line-height:24px;color:#3A2444;">{{ $postPreview['text'] }}</p>
        @endif
        @if($postPreview['image'])
            <img src="{{ $postPreview['image']['url'] }}" alt="{{ $postPreview['image']['alt'] }}" width="{{ $postPreview['image']['width'] }}" style="display:block;max-width:100%;height:auto;margin-top:20px;border-radius:8px;">
        @elseif($postPreview['text'] === '')
            <p style="margin:20px 0 0;font-size:14px;line-height:22px;color:#6B5B70;">{{ $postPreview['attachment'] ?: __('mail.post_preview.no_text', [], $locale) }}</p>
        @endif
    </x-email-note>
    @if($publishedUrl)
        <table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0" style="margin:4px auto 0;">
            <tr>
                <td style="vertical-align:middle;padding-right:6px;">
                    <a href="{{ $publishedUrl }}" style="display:inline-block;text-decoration:none;font-weight:700;border-radius:10px;border:2px solid #3A2444;background-color: #ddd6fe;padding:10px 16px;font-size:14px;line-height:20px;color:#3A2444;">{{ __('mail.post_published.button', [], $locale) }}</a>
                </td>
                <td style="vertical-align:middle;padding-left:6px;">
                    <a href="{{ $url }}" style="display:inline-block;text-decoration:none;font-weight:700;border-radius:10px;border:2px solid #3A2444;background-color: #ffffff;padding:10px 16px;font-size:14px;line-height:20px;color:#3A2444;">{{ __('mail.post_published.open_in_app', [], $locale) }}</a>
                </td>
            </tr>
        </table>
    @else
        <x-email-button :href="$url">{{ __('mail.post_published.open_in_app', [], $locale) }}</x-email-button>
    @endif
</x-email-layout>
