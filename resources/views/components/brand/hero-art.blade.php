{{-- لوحة زخرفية للواجهة: شنط مرسومة داخل أقواس مستوحاة من الشعار. ليست صورة منتج حقيقي. --}}
<svg {{ $attributes->merge(['class' => 'w-full h-auto']) }} viewBox="0 0 560 520" role="img" aria-hidden="true" focusable="false">
    <defs>
        <clipPath id="arch-a"><path d="M40 520V170a120 120 0 0 1 240 0v350z"/></clipPath>
        <clipPath id="arch-b"><path d="M300 520V110a110 110 0 0 1 220 0v410z"/></clipPath>
    </defs>

    {{-- القوس الأول: خلفية رملية + شنطة خضراء --}}
    <g clip-path="url(#arch-a)">
        <rect x="40" y="40" width="240" height="480" fill="#EDE6D8"/>
        <circle cx="160" cy="470" r="150" fill="#D9CFBB" opacity=".55"/>
        <g transform="translate(78 205)">
            <path d="M50 58V40a32 32 0 0 1 64 0v18" fill="none" stroke="#0A3529" stroke-width="9"/>
            <path d="M22 54h120l22 150H0z" fill="#0E4A3A"/>
            <path d="M22 54h120l-6 18H28z" fill="#0A3529"/>
            <path d="M82 72v132" stroke="#175843" stroke-width="2"/>
            <rect x="72" y="92" width="20" height="14" rx="3" fill="#B89A6A"/>
        </g>
    </g>

    {{-- القوس الثاني: خلفية خضراء + شنطة عاجية بيد خضراء --}}
    <g clip-path="url(#arch-b)">
        <rect x="300" y="0" width="220" height="520" fill="#0E4A3A"/>
        <path d="M300 340c60-40 160-40 220 0v180H300z" fill="#0A3529"/>
        <g transform="translate(334 170)">
            <path d="M40 70C40 20 112 20 112 70" fill="none" stroke="#DCE7E1" stroke-width="8"/>
            <path d="M8 70h136a8 8 0 0 1 8 8l-10 120a10 10 0 0 1-10 9H20a10 10 0 0 1-10-9L0 78a8 8 0 0 1 8-8z" fill="#FAF8F3"/>
            <path d="M0 96h152" stroke="#D9CFBB" stroke-width="2"/>
            <path d="M58 96c0 20 36 20 36 0" fill="none" stroke="#B89A6A" stroke-width="4"/>
        </g>
    </g>

    {{-- إطارا القوسين --}}
    <path d="M40 520V170a120 120 0 0 1 240 0v350" fill="none" stroke="#0E4A3A" stroke-width="2" opacity=".25"/>
    <path d="M300 520V110a110 110 0 0 1 220 0v410" fill="none" stroke="#B89A6A" stroke-width="2" opacity=".6"/>
</svg>
