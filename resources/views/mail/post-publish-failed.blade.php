@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :heading="__('mail.post_publish_failed.heading', [], $locale)" :preview-text="$previewText" :locale="$locale">
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{{ __('mail.post_publish_failed.body', ['workspace' => $workspaceName], $locale) }}</p>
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
        @elseif($postPreview['attachment'])
            <p style="margin:20px 0 0;font-size:14px;line-height:22px;color:#6B5B70;">{{ $postPreview['attachment'] }}</p>
        @endif
    </x-email-note>
    @if(filled($publication['error'] ?? null))
        <p style="margin:0 0 6px;font-size:14px;line-height:22px;font-weight:700;color:#3A2444;">{{ __('mail.post_preview.error', [], $locale) }}</p>
        <p style="margin:0;font-size:14px;line-height:22px;color:#6B5B70;">{{ $publication['error'] }}</p>
    @endif
    <x-email-button :href="$url">{{ __('mail.post_publish_failed.button', [], $locale) }}</x-email-button>
</x-email-layout>
