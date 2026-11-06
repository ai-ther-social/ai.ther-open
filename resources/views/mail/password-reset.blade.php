@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :preview-text="$previewText" :locale="$locale" :manage-notifications="false">
    <p style="margin:0 0 14px;font-size:16px;line-height:26px;color:#3A2444;">{{ __('mail.password_reset.greeting', ['name' => $user->name], $locale) }}</p>
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{{ __('mail.password_reset.body', [], $locale) }}</p>
    <x-email-button :href="$url">{{ __('mail.password_reset.button', [], $locale) }}</x-email-button>
    <p style="margin:22px 0 0;font-size:13px;line-height:21px;color:#6B5B70;">{{ __('mail.password_reset.expiry', [], $locale) }}</p>
    <p style="margin:12px 0 0;font-size:13px;line-height:21px;color:#6B5B70;">{{ __('mail.password_reset.ignore', [], $locale) }}</p>
</x-email-layout>
