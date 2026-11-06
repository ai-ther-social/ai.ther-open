@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :preview-text="$previewText" :locale="$locale">
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{{ __('mail.webhook_paused.body', [], $locale) }}</p>
    <x-email-note tone="blush">
        <div><strong>{{ __('webhooks.create.endpoint', [], $locale) }}</strong></div>
        <p dir="ltr" style="margin:6px 0 0;font-weight:600;">{{ $endpoint }}</p>
        <div style="margin-top:6px;">{{ __('mail.webhook_paused.next_steps', [], $locale) }}</div>
    </x-email-note>
    <x-email-button :href="$url">{{ __('mail.webhook_paused.button', [], $locale) }}</x-email-button>
</x-email-layout>
