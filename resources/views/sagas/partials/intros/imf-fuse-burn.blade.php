<div class="saga-intro-overlay saga-intro-imf" data-saga-intro="imf-fuse-burn" aria-hidden="true">
    <svg class="imf-fuse-svg" viewBox="0 0 640 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="imfBurnGrad" x1="20" y1="60" x2="620" y2="60" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#e83434" />
                <stop offset="55%" stop-color="#ff882a" />
                <stop offset="100%" stop-color="#fff0c2" />
            </linearGradient>
        </defs>

        {{-- Pavio apagado restante --}}
        <path
            class="imf-fuse-track"
            d="M24 62 Q110 34 195 62 T365 62 T535 60 L616 58"
            stroke="rgba(255, 255, 255, 0.24)"
            stroke-width="4"
            stroke-linecap="round"
        />

        {{-- Rastro incandescente queimado --}}
        <path
            class="imf-fuse-burn"
            d="M24 62 Q110 34 195 62 T365 62 T535 60 L616 58"
            stroke="url(#imfBurnGrad)"
            stroke-width="4.5"
            stroke-linecap="round"
        />

        {{-- Faísca na ponta do pavio --}}
        <g class="imf-spark" transform="translate(24, 62)">
            <circle class="imf-spark-halo" r="14" fill="#ff882a" fill-opacity="0.35" />
            <path d="M0 -13 L2.6 -2.6 L13 0 L2.6 2.6 L0 13 L-2.6 2.6 L-13 0 L-2.6 -2.6 Z" fill="#fff5d4" />
            <circle r="4" fill="#ffffff" />
        </g>
    </svg>
</div>
