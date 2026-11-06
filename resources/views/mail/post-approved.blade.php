@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :heading="__('mail.post_approved.heading', [], $locale)" :preview-text="$previewText" :locale="$locale">
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{{ __('mail.post_approved.body', ['name' => $approverName, 'workspace' => $workspaceName], $locale) }}</p>
    @if($channel)
        <x-email-note tone="mint">
            <div style="display:flex;align-items:center;gap:8px;">
                <img src="{{ asset('images/accounts/'.$channel->socialAccount->platform->network().'.png') }}" width="18" height="18" alt="" style="display:inline-block;width:18px;height:18px;border:0;vertical-align:middle;">
                <strong style="vertical-align:middle;">{{ $channel->socialAccount->platform->label() }}</strong>
                <span style="vertical-align:middle;">· {{ $channel->socialAccount->accountDisplayName() }}</span>
            </div>
        </x-email-note>
    @endif
    <p style="margin:16px 0 0;font-size:14px;line-height:22px;color:#3A2444;">
        <strong>{{ __('mail.post_approved.goes_out', [], $locale) }}</strong><br>
        {{ $goesOutAt ?? __('mail.post_approved.publishing_now', [], $locale) }}
    </p>
    <x-email-button :href="$url">{{ __('mail.post_approved.button', [], $locale) }}</x-email-button>
</x-email-layout>
