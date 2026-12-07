{{-- Original mosque illustration: dome, minarets, crescent moon and stars inside an arch. --}}
<svg viewBox="0 0 400 470" xmlns="http://www.w3.org/2000/svg" {{ $attributes }} aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="mq-sky" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#0e5e47" />
            <stop offset="0.65" stop-color="#137556" />
            <stop offset="1" stop-color="#2b8a6c" />
        </linearGradient>
        <radialGradient id="mq-glow" cx="0.5" cy="0.62" r="0.5">
            <stop offset="0" stop-color="#e8d7ad" stop-opacity="0.38" />
            <stop offset="1" stop-color="#e8d7ad" stop-opacity="0" />
        </radialGradient>
        <clipPath id="mq-arch"><path d="M0 470V205A200 200 0 0 1 400 205V470Z" /></clipPath>
        <mask id="mq-moon">
            <rect width="400" height="470" fill="#fff" />
            <circle cx="334" cy="82" r="27" fill="#000" />
        </mask>
        <path id="mq-star" d="M0-7 1.8-1.8 7 0 1.8 1.8 0 7-1.8 1.8-7 0-1.8-1.8Z" />
    </defs>

    <g clip-path="url(#mq-arch)">
        <rect width="400" height="470" fill="url(#mq-sky)" />
        <rect width="400" height="470" fill="url(#mq-glow)" />

        {{-- Moon and stars --}}
        <circle cx="322" cy="82" r="30" fill="#e8d7ad" mask="url(#mq-moon)" />
        <g fill="#f4ecd8">
            <use href="#mq-star" x="92" y="86" />
            <use href="#mq-star" x="168" y="52" transform="translate(168 52) scale(.7) translate(-168 -52)" />
            <use href="#mq-star" x="262" y="132" transform="translate(262 132) scale(.55) translate(-262 -132)" />
            <use href="#mq-star" x="48" y="156" transform="translate(48 156) scale(.6) translate(-48 -156)" />
            <use href="#mq-star" x="352" y="168" transform="translate(352 168) scale(.5) translate(-352 -168)" />
        </g>

        {{-- Mosque silhouette --}}
        <g fill="#032b21">
            {{-- minarets --}}
            <path d="M10 252 26 204 42 252Z" />
            <rect x="14" y="250" width="24" height="152" />
            <rect x="8" y="268" width="36" height="6" rx="2" />
            <path d="M358 252 374 204 390 252Z" />
            <rect x="362" y="250" width="24" height="152" />
            <rect x="356" y="268" width="36" height="6" rx="2" />
            <rect x="25" y="190" width="2" height="16" /><circle cx="26" cy="188" r="3.5" />
            <rect x="373" y="190" width="2" height="16" /><circle cx="374" cy="188" r="3.5" />

            {{-- side domes --}}
            <rect x="50" y="342" width="62" height="60" />
            <path d="M50 342A31 34 0 0 1 112 342Z" />
            <rect x="288" y="342" width="62" height="60" />
            <path d="M288 342A31 34 0 0 1 350 342Z" />

            {{-- main hall and dome --}}
            <rect x="108" y="300" width="184" height="102" />
            <rect x="124" y="288" width="152" height="16" />
            <path d="M122 290A78 88 0 0 1 278 290Z" />
            <rect x="198" y="186" width="4" height="30" />
            <circle cx="200" cy="184" r="6" />
            <rect x="0" y="400" width="400" height="70" fill="#021f18" />
        </g>

        {{-- Finial crescent --}}
        <path d="M200 156a9 9 0 1 0 6 16 7 7 0 1 1-6-16Z" fill="#e8d7ad" />

        {{-- Lit windows and door --}}
        <g fill="#e8d7ad">
            <path d="M182 400V352A18 18 0 0 1 218 352V400Z" opacity="0.95" />
            <path d="M130 372v-26a10 10 0 0 1 20 0v26Z" opacity="0.85" />
            <path d="M250 372v-26a10 10 0 0 1 20 0v26Z" opacity="0.85" />
            <path d="M72 392v-20a8 8 0 0 1 16 0v20Z" opacity="0.8" />
            <path d="M312 392v-20a8 8 0 0 1 16 0v20Z" opacity="0.8" />
            <rect x="24" y="300" width="4" height="18" rx="2" opacity="0.8" />
            <rect x="372" y="300" width="4" height="18" rx="2" opacity="0.8" />
            <rect x="24" y="340" width="4" height="18" rx="2" opacity="0.8" />
            <rect x="372" y="340" width="4" height="18" rx="2" opacity="0.8" />
            <path d="M190 262a10 10 0 0 1 20 0v14h-20Z" opacity="0.8" />
        </g>
    </g>

    <path d="M10 470V205A190 190 0 0 1 390 205V470" fill="none" stroke="#e8d7ad" stroke-opacity="0.45" stroke-width="1.5" />
</svg>
