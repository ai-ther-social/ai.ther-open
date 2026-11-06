@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :heading="__('mail.account_disconnected.heading', [], $locale)" :preview-text="$previewText" :locale="$locale">
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{{ __('mail.account_disconnected.body', ['platform' => $platformName, 'account' => $accountName, 'workspace' => $workspaceName], $locale) }}</p>
    <x-email-note tone="butter">
        {{ __('mail.account_disconnected.note', [], $locale) }}
        @if(filled($reasonLabel ?? null))
            <br>{{ $reasonLabel }}
        @else
            <br>{{ __('mail.account_disconnected.reason_expired', [], $locale) }}
        @endif
    </x-email-note>
    <x-email-button :href="$url">{{ __('mail.account_disconnected.button', [], $locale) }}</x-email-button>
</x-email-layout>
