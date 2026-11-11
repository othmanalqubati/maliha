@props(['class' => 'size-10', 'tone' => 'brand'])
{{--
    علامة «مليحة» — إعادة رسم متجهية للشعار: قوسان متقاطعان داخل جسم الشنطة.
    tone=light للخلفيات الداكنة. (تُستبدل بملف الشعار المتجهي الأصلي عند توفره)
--}}
@php
    $fg = $tone === 'light' ? '#FFFFFF' : '#0E4A3A';
    $bg = $tone === 'light' ? '#0E4A3A' : '#FFFFFF';
    $uid = 'mk'.substr(md5(uniqid('', true)), 0, 6);
@endphp
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="62 70 480 420" aria-hidden="true" focusable="false">
    <defs>
        <clipPath id="{{ $uid }}"><path d="M117 213H487L512 470H92Z"/></clipPath>
    </defs>
    <path d="M179 226A123 118 0 0 1 425 226" fill="none" stroke="{{ $fg }}" stroke-width="28"/>
    <path d="M117 213H487L512 470H92Z" fill="{{ $fg }}"/>
    <g clip-path="url(#{{ $uid }})">
        <g fill="{{ $bg }}">
            <path d="M255 470V340A127 114 0 0 1 509 340V470Z"/>
            <path d="M95 470V340A127 114 0 0 1 349 340V470Z"/>
        </g>
        <g fill="none" stroke="{{ $fg }}" stroke-width="26">
            <path d="M255 480V340A127 114 0 0 1 509 340V480"/>
            <path d="M95 480V340A127 114 0 0 1 349 340V480"/>
        </g>
        <g fill="{{ $fg }}">
            <path d="M80 470V306C140 330 206 400 236 470Z"/>
            <path d="M524 470V306C464 330 398 400 368 470Z"/>
        </g>
    </g>
</svg>
