<div class="saga-intro-overlay saga-intro-compass" data-saga-intro="sparrow-compass" aria-hidden="true">
    <svg class="compass-svg" viewBox="0 0 320 320" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <radialGradient id="compassSeaGlow" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#2ec4a6" stop-opacity="0.88" />
                <stop offset="55%" stop-color="#deb860" stop-opacity="0.28" />
                <stop offset="100%" stop-color="#081013" stop-opacity="0" />
            </radialGradient>
            <linearGradient id="compassBrassGrad" x1="50" y1="50" x2="270" y2="270" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#fff0c4" />
                <stop offset="52%" stop-color="#deb860" />
                <stop offset="100%" stop-color="#876627" />
            </linearGradient>
        </defs>

        {{-- Halo espectral esmeralda --}}
        <circle class="compass-glow" cx="160" cy="160" r="136" fill="url(#compassSeaGlow)" />

        {{-- Aro dourado e rosa dos ventos de 8 pontas --}}
        <g class="compass-dial">
            <circle cx="160" cy="160" r="108" stroke="url(#compassBrassGrad)" stroke-width="5" />
            <circle cx="160" cy="160" r="94" stroke="url(#compassBrassGrad)" stroke-width="1.4" stroke-opacity="0.65" />

            {{-- 4 pontos principais --}}
            <path d="M160 66 L172 148 L160 160 L148 148 Z" fill="url(#compassBrassGrad)" fill-opacity="0.82" />
            <path d="M254 160 L172 172 L160 160 L172 148 Z" fill="url(#compassBrassGrad)" fill-opacity="0.6" />
            <path d="M160 254 L148 172 L160 160 L172 172 Z" fill="url(#compassBrassGrad)" fill-opacity="0.6" />
            <path d="M66 160 L148 148 L160 160 L148 172 Z" fill="url(#compassBrassGrad)" fill-opacity="0.6" />

            {{-- 4 pontos colaterais --}}
            <path d="M224 96 L170 154 L160 160 L166 150 Z" fill="#2ec4a6" fill-opacity="0.72" />
            <path d="M224 224 L166 170 L160 160 L170 166 Z" fill="#2ec4a6" fill-opacity="0.72" />
            <path d="M96 224 L150 166 L160 160 L154 170 Z" fill="#2ec4a6" fill-opacity="0.72" />
            <path d="M96 96 L154 150 L160 160 L150 166 Z" fill="#2ec4a6" fill-opacity="0.72" />
        </g>

        {{-- Agulha solta da bússola de Jack Sparrow --}}
        <g class="compass-needle">
            <polygon points="160,72 171,160 160,174 149,160" fill="#2ec4a6" stroke="#ffffff" stroke-width="1.4" />
            <polygon points="160,248 169,160 160,174 151,160" fill="#876627" stroke="#deb860" stroke-width="1" />
            <circle cx="160" cy="160" r="9" fill="#fff2c8" stroke="#deb860" stroke-width="2" />
        </g>
    </svg>
</div>
