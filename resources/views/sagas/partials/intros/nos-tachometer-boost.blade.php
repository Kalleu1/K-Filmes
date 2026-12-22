<div class="saga-intro-overlay saga-intro-fast" data-saga-intro="nos-tachometer-boost" aria-hidden="true">
    <svg class="nos-rpm-svg" viewBox="0 0 420 280" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="nosArcGrad" x1="100" y1="200" x2="320" y2="90" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#30d0ff" />
                <stop offset="68%" stop-color="#7ce8ff" />
                <stop offset="100%" stop-color="#ff7a30" />
            </linearGradient>
            <radialGradient id="nosBlastGrad" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#e8fbff" stop-opacity="0.95" />
                <stop offset="40%" stop-color="#30d0ff" stop-opacity="0.6" />
                <stop offset="100%" stop-color="#090c13" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Jatos duplos de purga de Nitro (NOS) --}}
        <path class="nos-plume nos-plume--left" d="M128 188 L22 146 L42 188 L14 212 Z" fill="url(#nosBlastGrad)" />
        <path class="nos-plume nos-plume--right" d="M292 188 L398 146 L378 188 L406 212 Z" fill="url(#nosBlastGrad)" />

        {{-- Aro do conta-giros RPM --}}
        <path
            class="nos-dial-track"
            d="M118 214 A108 108 0 1 1 302 214"
            stroke="rgba(255, 255, 255, 0.16)"
            stroke-width="8"
            stroke-linecap="round"
        />
        <path
            class="nos-dial-active"
            d="M118 214 A108 108 0 1 1 302 214"
            stroke="url(#nosArcGrad)"
            stroke-width="8"
            stroke-linecap="round"
        />
        <path
            class="nos-redline"
            d="M286 92 A108 108 0 0 1 302 214"
            stroke="#ff5530"
            stroke-width="4"
            stroke-dasharray="7 5"
            stroke-linecap="round"
        />

        {{-- Shift-light de troca de marcha --}}
        <circle class="nos-shift-light" cx="210" cy="86" r="7" fill="#30d0ff" />

        {{-- Ponteiro do conta-giros (pivô em 210, 158) --}}
        <g class="nos-needle">
            <line x1="210" y1="158" x2="210" y2="68" stroke="#ff7a30" stroke-width="4.2" stroke-linecap="round" />
            <circle cx="210" cy="158" r="11" fill="#0d1320" stroke="#30d0ff" stroke-width="3" />
        </g>

        <text x="210" y="202" text-anchor="middle" fill="#b8ecff" font-family="Orbitron, sans-serif" font-size="13" font-weight="700" letter-spacing="3">NOS · RPM</text>
    </svg>
</div>
