@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :heading="__('mail.post_at_risk.heading', [], $locale)" :preview-text="$previewText" :locale="$locale">
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{{ $intro }}</p>
    <x-email-note tone="butter">
        @foreach($atRiskGroups as $group)
            <div style="margin:{{ $loop->first ? '0' : '10px' }} 0 0;"><strong>{{ $group['account']->platform->label() }} · {{ $group['account']->accountDisplayName() }}</strong><br><span style="font-size:13px;">{{ $group['postsLabel'] }}</span></div>
        @endforeach
    </x-email-note>
    <p style="margin:18px 0 0;font-size:15px;line-height:24px;color:#3A2444;">{{ $reconnectCta }}</p>
    <x-email-button :href="$url">{{ $buttonText }}</x-email-button>
</x-email-layout>
