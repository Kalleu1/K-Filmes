<div class="saga-intro-overlay saga-intro-madmax" data-saga-intro="citadel-chrome-wheel" aria-hidden="true">
    <svg class="mm-wheel-svg" viewBox="0 0 380 300" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="mmChromeGrad" x1="110" y1="60" x2="270" y2="240" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#fff4d2" />
                <stop offset="48%" stop-color="#fad45c" />
                <stop offset="100%" stop-color="#ff8626" />
            </linearGradient>
            <radialGradient id="mmFireGrad" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#fff2b8" stop-opacity="0.95" />
                <stop offset="45%" stop-color="#ff8626" stop-opacity="0.68" />
                <stop offset="100%" stop-color="#130b08" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Labaredas gêmeas do motor V8 --}}
        <path class="mm-flame mm-flame--left" d="M132 152 L22 82 L54 142 L18 172 L78 176 Z" fill="url(#mmFireGrad)" />
        <path class="mm-flame mm-flame--right" d="M248 152 L358 82 L326 142 L362 172 L302 176 Z" fill="url(#mmFireGrad)" />

        {{-- Volante cromado do Culto V8 --}}
        <g class="mm-wheel">
            <circle class="mm-rim-outer" cx="190" cy="150" r="82" stroke="url(#mmChromeGrad)" stroke-width="5" />
            <circle class="mm-rim-inner" cx="190" cy="150" r="68" stroke="#ff8626" stroke-opacity="0.55" stroke-width="1.6" />
            <path class="mm-spokes" d="M112 138 L164 146 M268 138 L216 146 M190 230 L190 182" stroke="url(#mmChromeGrad)" stroke-width="7" stroke-linecap="round" />

            {{-- Emblema central de caveira/pistões V8 --}}
            <path
                class="mm-skull"
                d="M170 134 C170 118 210 118 210 134 C210 145 204 152 202 158 L202 172 L194 168 L190 173 L186 168 L178 172 L178 158 C176 152 170 145 170 134 Z"
                fill="#180e0a"
                stroke="url(#mmChromeGrad)"
                stroke-width="2.6"
            />
            <circle cx="182" cy="138" r="4" fill="#ff8626" />
            <circle cx="198" cy="138" r="4" fill="#ff8626" />
        </g>
    </svg>
</div>
