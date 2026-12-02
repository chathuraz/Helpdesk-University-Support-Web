<div class="landing-art" aria-hidden="true">
    <svg viewBox="0 0 936 606" preserveAspectRatio="xMidYMax slice" focusable="false">
        <defs>
            <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#E1F4FB"/>
                <stop offset="0.5" stop-color="#BBECF6"/>
                <stop offset="1" stop-color="#76DDEC"/>
            </linearGradient>
            <radialGradient id="glow" cx="0.78" cy="0.12" r="0.55">
                <stop offset="0" stop-color="#FFFFFF" stop-opacity="0.85"/>
                <stop offset="1" stop-color="#FFFFFF" stop-opacity="0"/>
            </radialGradient>
            <linearGradient id="cloud" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#FFFFFF"/>
                <stop offset="1" stop-color="#D3F1F8"/>
            </linearGradient>
            <linearGradient id="trail" x1="0" y1="0" x2="1" y2="0">
                <stop offset="0" stop-color="#FFFFFF" stop-opacity="0"/>
                <stop offset="1" stop-color="#FFFFFF" stop-opacity="0.6"/>
            </linearGradient>
        </defs>

        <rect width="936" height="606" fill="url(#sky)"/>
        <rect width="936" height="606" fill="url(#glow)"/>

        {{-- distant birds --}}
        <g fill="none" stroke="#5AAFC4" stroke-width="2" stroke-linecap="round" opacity="0.55">
            <path d="M640 120 q6 -6 12 0 q6 -6 12 0"/>
            <path d="M676 98 q5 -5 10 0 q5 -5 10 0"/>
            <path d="M612 146 q4 -4 8 0 q4 -4 8 0"/>
        </g>

        {{-- paper plane and trail --}}
        <path d="M330 330 C440 300 530 262 600 222" fill="none" stroke="url(#trail)" stroke-width="3" stroke-dasharray="2 12" stroke-linecap="round"/>
        <g transform="translate(596 150)">
            <g class="art-plane">
                <path d="M0 58 L118 0 L74 96 Z" fill="#FFFFFF"/>
                <path d="M44 66 L118 0 L74 96 Z" fill="#E3F1F8"/>
                <path d="M0 58 L44 66 L52 92 Z" fill="#C7E2EE"/>
            </g>
        </g>

        {{-- campus skyline resting on the clouds --}}
        <g class="art-campus" fill="#FFFFFF" opacity="0.92">
            <rect x="520" y="404" width="64" height="120"/>
            <rect x="590" y="372" width="96" height="152"/>
            <path d="M584 376 L638 336 L692 376 Z"/>
            <rect x="634" y="298" width="8" height="40"/>
            <rect x="692" y="420" width="70" height="104"/>
            <rect x="768" y="396" width="52" height="128"/>
        </g>
        <g fill="#9AD9E8" opacity="0.85">
            <rect x="532" y="420" width="12" height="16"/><rect x="556" y="420" width="12" height="16"/>
            <rect x="532" y="448" width="12" height="16"/><rect x="556" y="448" width="12" height="16"/>
            <rect x="604" y="392" width="14" height="20"/><rect x="630" y="392" width="14" height="20"/><rect x="656" y="392" width="14" height="20"/>
            <rect x="604" y="424" width="14" height="20"/><rect x="630" y="424" width="14" height="20"/><rect x="656" y="424" width="14" height="20"/>
            <rect x="626" y="470" width="24" height="54"/>
            <rect x="704" y="436" width="12" height="16"/><rect x="728" y="436" width="12" height="16"/>
            <rect x="780" y="412" width="12" height="16"/><rect x="798" y="412" width="12" height="16"/>
        </g>
        <path d="M642 300 L664 307 L642 314 Z" fill="#003399"/>

        {{-- clouds --}}
        <g fill="url(#cloud)">
            <path d="M0 420 C40 392 92 400 108 424 C128 380 210 372 240 424 C282 404 334 424 342 466 C394 456 436 496 414 546 C452 562 444 606 444 606 L0 606 Z"/>
            <path d="M936 446 C900 432 866 452 856 476 C814 448 762 468 760 516 C716 512 680 540 690 576 C640 560 590 572 572 606 L936 606 Z"/>
            <path d="M380 606 C396 566 446 552 480 572 C506 540 572 544 590 580 C630 566 676 584 680 606 Z"/>
        </g>
        <g fill="#FFFFFF" opacity="0.7">
            <ellipse cx="730" cy="330" rx="56" ry="13"/>
            <ellipse cx="756" cy="320" rx="32" ry="13"/>
            <ellipse cx="540" cy="66" rx="44" ry="10"/>
        </g>
    </svg>
</div>
