<div class="saga-intro-overlay saga-intro-matrix" data-saga-intro="matrix-pills" aria-hidden="true">
    <svg class="mx-pills-svg" viewBox="0 0 600 300" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <radialGradient id="mxRedHalo" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#ff4d5a" stop-opacity="0.88" />
                <stop offset="55%" stop-color="#ef3340" stop-opacity="0.32" />
                <stop offset="100%" stop-color="#060e0a" stop-opacity="0" />
            </radialGradient>
            <radialGradient id="mxBlueHalo" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#5ab4ff" stop-opacity="0.88" />
                <stop offset="55%" stop-color="#2b8cff" stop-opacity="0.32" />
                <stop offset="100%" stop-color="#060e0a" stop-opacity="0" />
            </radialGradient>
            <linearGradient id="mxRedPill" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#ff858d" />
                <stop offset="50%" stop-color="#ef2938" />
                <stop offset="100%" stop-color="#8b0d18" />
            </linearGradient>
            <linearGradient id="mxBluePill" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#8fd1ff" />
                <stop offset="50%" stop-color="#2584ff" />
                <stop offset="100%" stop-color="#0c3c8c" />
            </linearGradient>
            <radialGradient id="mxCodeFlash" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#b9ffd6" stop-opacity="0.85" />
                <stop offset="45%" stop-color="#34e880" stop-opacity="0.35" />
                <stop offset="100%" stop-color="#060e0a" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Pulso digital de encerramento --}}
        <circle class="mx-choice-flash" cx="170" cy="148" r="145" fill="url(#mxCodeFlash)" />

        {{-- MÃO ESQUERDA com a PÍLULA VERMELHA --}}
        <g class="mx-hand mx-hand--left">
            {{-- Antebraço e palma aberta voltada para cima --}}
            <path
                d="M28 242 L98 206 C126 192 148 188 178 192 C202 194 226 184 246 168 C252 162 258 168 252 178 C236 202 206 218 176 222 C152 226 122 232 94 248 L36 276 Z"
                fill="#0b1510"
                stroke="#34e880"
                stroke-width="2"
                stroke-opacity="0.65"
                stroke-linejoin="round"
            />
            {{-- Polegar dobrado em profundidade e linhas da palma --}}
            <path d="M126 196 C138 176 154 170 166 176 C172 180 166 190 154 194" fill="#0d1a14" stroke="#34e880" stroke-width="1.8" stroke-opacity="0.6" stroke-linecap="round" />
            <path d="M148 204 C172 208 196 202 222 188" stroke="#34e880" stroke-width="1.2" stroke-opacity="0.35" stroke-linecap="round" />

            {{-- Pílula VERMELHA na palma esquerda --}}
            <g class="mx-pill mx-pill--red" transform="translate(174, 152) rotate(-14)">
                <circle r="44" fill="url(#mxRedHalo)" />
                <rect x="-24" y="-11" width="48" height="22" rx="11" fill="url(#mxRedPill)" stroke="#ffb4b8" stroke-width="1.4" />
                <line x1="0" y1="-10" x2="0" y2="10" stroke="rgba(255,255,255,0.32)" stroke-width="1.2" />
                <rect x="-16" y="-6.5" width="22" height="4.5" rx="2.2" fill="#ffffff" fill-opacity="0.72" />
            </g>
        </g>

        {{-- MÃO DIREITA com a PÍLULA AZUL (anatomia espelhada na direita) --}}
        <g class="mx-hand mx-hand--right">
            <g transform="translate(600, 0) scale(-1, 1)">
                <path
                    d="M28 242 L98 206 C126 192 148 188 178 192 C202 194 226 184 246 168 C252 162 258 168 252 178 C236 202 206 218 176 222 C152 226 122 232 94 248 L36 276 Z"
                    fill="#0b1510"
                    stroke="#34e880"
                    stroke-width="2"
                    stroke-opacity="0.65"
                    stroke-linejoin="round"
                />
                <path d="M126 196 C138 176 154 170 166 176 C172 180 166 190 154 194" fill="#0d1a14" stroke="#34e880" stroke-width="1.8" stroke-opacity="0.6" stroke-linecap="round" />
                <path d="M148 204 C172 208 196 202 222 188" stroke="#34e880" stroke-width="1.2" stroke-opacity="0.35" stroke-linecap="round" />
            </g>

            {{-- Pílula AZUL na palma direita --}}
            <g class="mx-pill mx-pill--blue" transform="translate(426, 152) rotate(14)">
                <circle r="44" fill="url(#mxBlueHalo)" />
                <rect x="-24" y="-11" width="48" height="22" rx="11" fill="url(#mxBluePill)" stroke="#b8e2ff" stroke-width="1.4" />
                <line x1="0" y1="-10" x2="0" y2="10" stroke="rgba(255,255,255,0.32)" stroke-width="1.2" />
                <rect x="-16" y="-6.5" width="22" height="4.5" rx="2.2" fill="#ffffff" fill-opacity="0.72" />
            </g>
        </g>
    </svg>
</div>
