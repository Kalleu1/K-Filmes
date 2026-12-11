<div class="saga-intro-overlay saga-intro-dune" data-saga-intro="arrakis-eclipse" aria-hidden="true">
    <svg class="dune-svg" viewBox="0 0 480 300" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <radialGradient id="duneCoronaGrad" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#fff0c8" />
                <stop offset="38%" stop-color="#e69a4a" stop-opacity="0.88" />
                <stop offset="72%" stop-color="#c46828" stop-opacity="0.32" />
                <stop offset="100%" stop-color="#140e0a" stop-opacity="0" />
            </radialGradient>
            <radialGradient id="duneEyeGlow" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="45%" stop-color="#40b2ff" />
                <stop offset="100%" stop-color="#40b2ff" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Coroa solar âmbar/ouro do eclipse de Arrakis --}}
        <circle class="dune-corona" cx="240" cy="136" r="108" fill="url(#duneCoronaGrad)" />

        {{-- Disco eclipsado e anel dourado fino --}}
        <g class="dune-eclipse">
            <circle class="dune-disc" cx="240" cy="136" r="64" fill="#140e0a" />
            <circle class="dune-ring" cx="240" cy="136" r="66" stroke="#f6bd76" stroke-width="2.2" stroke-opacity="0.85" />
        </g>

        {{-- Olhos azuis da especiaria dentro da sombra --}}
        <g class="dune-eyes">
            <ellipse cx="222" cy="136" rx="14" ry="8" fill="url(#duneEyeGlow)" />
            <ellipse cx="258" cy="136" rx="14" ry="8" fill="url(#duneEyeGlow)" />
            <ellipse cx="222" cy="136" rx="6" ry="3.2" fill="#9de0ff" />
            <ellipse cx="258" cy="136" rx="6" ry="3.2" fill="#9de0ff" />
            <circle cx="222" cy="136" r="2" fill="#ffffff" />
            <circle cx="258" cy="136" r="2" fill="#ffffff" />
        </g>

        {{-- Silhueta de dunas na base --}}
        <g class="dune-horizon">
            <path d="M0 264 Q120 218 248 248 T480 236 L480 300 L0 300 Z" fill="#140e0a" fill-opacity="0.88" />
            <path d="M0 264 Q120 218 248 248 T480 236" stroke="#e69a4a" stroke-width="1.6" stroke-opacity="0.55" />
        </g>
    </svg>
</div>
