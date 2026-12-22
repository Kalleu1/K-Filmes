<div class="saga-intro-overlay saga-intro-alien" data-saga-intro="nostromo-motion-tracker" aria-hidden="true">
    <svg class="alien-tracker-svg" viewBox="0 0 340 300" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="alienSweepGrad" x1="170" y1="244" x2="170" y2="54" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#74ee68" stop-opacity="0.06" />
                <stop offset="100%" stop-color="#74ee68" stop-opacity="0.38" />
            </linearGradient>
        </defs>

        {{-- Grade tática do Rastreador M314 (cone de 110 graus) --}}
        <path class="at-cone-border" d="M170 244 L56 84 A196 196 0 0 1 284 84 Z" stroke="#74ee68" stroke-opacity="0.65" stroke-width="2" fill="rgba(6, 15, 11, 0.55)" />
        <path class="at-arc" d="M86 126 A144 144 0 0 1 254 126" stroke="#74ee68" stroke-opacity="0.36" stroke-width="1.3" stroke-dasharray="5 5" />
        <path class="at-arc" d="M116 168 A92 92 0 0 1 224 168" stroke="#74ee68" stroke-opacity="0.36" stroke-width="1.3" stroke-dasharray="5 5" />
        <line x1="170" y1="244" x2="170" y2="48" stroke="#74ee68" stroke-opacity="0.26" stroke-width="1.1" />

        {{-- Feixe de varredura (pivô em 170, 244) --}}
        <g class="at-sweep">
            <path d="M170 244 L144 52 A196 196 0 0 1 170 48 Z" fill="url(#alienSweepGrad)" />
            <line x1="170" y1="244" x2="170" y2="48" stroke="#a6ff9c" stroke-width="2.2" />
        </g>

        {{-- Sinal hostil Xenomorfo aproximando-se rapidamente --}}
        <g class="at-blip">
            <circle class="at-blip-ring" cx="188" cy="108" r="16" stroke="#baffb0" stroke-width="1.6" />
            <circle class="at-blip-dot" cx="188" cy="108" r="5.5" fill="#e8ffe4" />
        </g>

        <text x="170" y="274" text-anchor="middle" fill="#74ee68" font-family="Orbitron, monospace" font-size="11" font-weight="700" letter-spacing="3">MU/TH/UR · BIO-TRACKER</text>
    </svg>
</div>
