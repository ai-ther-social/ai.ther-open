@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :heading="__('mail.workspace_invite.heading', ['workspace' => $accountName], $locale)" :preview-text="$previewText" :locale="$locale" :manage-notifications="false">
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{!! __('mail.workspace_invite.intro', ['workspace' => $accountName], $locale) !!}</p>
    <x-email-note>{!! __('mail.workspace_invite.role', ['role' => $roleLabel], $locale) !!}</x-email-note>
    <x-email-button :href="$url">{{ __('mail.workspace_invite.button', [], $locale) }}</x-email-button>
    <p style="margin:22px 0 0;font-size:13px;line-height:21px;color:#6B5B70;">{{ __('mail.workspace_invite.expiry', [], $locale) }}</p>
</x-email-layout>
