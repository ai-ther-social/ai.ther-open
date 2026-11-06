@props(['tone' => 'lavender'])
@php
    $background = match ($tone) {
        'butter' => '#F3E3A4',
        'mint' => '#BFE3D0',
        'blush' => '#F1C7D8',
        default => '#C9BFE8',
    };
@endphp
<div style="margin:20px 0;padding:16px 18px;background:{{ $background }};border:2px solid #3A2444;border-radius:12px;color:#3A2444;font-size:14px;line-height:22px;">{{ $slot }}</div>
