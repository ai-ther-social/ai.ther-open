@php
    $locale = $locale ?? app()->getLocale();
    $previewText = $previewText ?? '';
    $title = $title ?? '';
@endphp
<x-email-layout :title="$title" :heading="__('mail.workspace_connections_disconnected.heading', [], $locale)" :preview-text="$previewText" :locale="$locale">
    <p style="margin:0;font-size:16px;line-height:26px;color:#6B5B70;">{!! $intro !!}</p>
    <x-email-note tone="butter">
        @foreach($disconnectedAccounts as $account)
            <div style="margin:{{ $loop->first ? '0' : '8px' }} 0 0;">
                <img src="{{ asset('images/accounts/'.$account->platform->network().'.png') }}" width="18" height="18" alt="" style="display:inline-block;width:18px;height:18px;border:0;vertical-align:middle;">
                <strong style="vertical-align:middle;">{{ $account->platform->label() }}</strong>
                <span style="vertical-align:middle;">· {{ $account->accountDisplayName() }}</span>
            </div>
        @endforeach
    </x-email-note>
    <p style="margin:18px 0 8px;font-size:15px;line-height:24px;font-weight:700;color:#3A2444;">{{ $reasonsTitle }}</p>
    <ul style="margin:0;padding-left:20px;font-size:14px;line-height:23px;color:#6B5B70;"><li>{{ $reasonExpired }}</li><li>{{ $reasonRevoked }}</li><li>{{ $reasonChanged }}</li></ul>
    <p style="margin:18px 0 0;font-size:15px;line-height:24px;color:#3A2444;">{{ $reconnectCta }}</p>
    <x-email-button :href="$url">{{ $buttonText }}</x-email-button>
</x-email-layout>
