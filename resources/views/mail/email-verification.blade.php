@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :preview-text="$previewText" :locale="$locale" :manage-notifications="false">
    <p style="margin:0 0 14px;font-size:16px;line-height:26px;color:#3A2444;">{{ __('mail.verification.greeting', ['name' => $user->name], $locale) }}</p>
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{{ __('mail.email_verification.body', [], $locale) }}</p>
    <x-email-button :href="$url">{{ __('mail.email_verification.button', [], $locale) }}</x-email-button>
    <p style="margin:22px 0 0;font-size:13px;line-height:21px;color:#6B5B70;">{{ __('mail.email_verification.ignore', [], $locale) }}</p>
</x-email-layout>
