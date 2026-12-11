<div class="saga-intro-overlay saga-intro-divergent" data-saga-intro="faction-glass-break" aria-hidden="true">
    <svg class="divergent-svg" viewBox="0 0 420 320" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <radialGradient id="divShatterGlow" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#ffffff" stop-opacity="0.88" />
                <stop offset="38%" stop-color="#eb7634" stop-opacity="0.52" />
                <stop offset="72%" stop-color="#6ec6e8" stop-opacity="0.24" />
                <stop offset="100%" stop-color="#0b0e14" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Brilho de impacto no centro --}}
        <circle class="div-impact-glow" cx="210" cy="160" r="128" fill="url(#divShatterGlow)" />

        {{-- Anel das 5 facções + 5 nodos em pentágono --}}
        <g class="div-ring">
            <circle cx="210" cy="160" r="88" stroke="#6ec6e8" stroke-width="2" stroke-opacity="0.72" />
            <circle class="div-node" cx="210" cy="72" r="8" fill="#eb7634" stroke="#ffffff" stroke-width="1.5" />
            <circle class="div-node" cx="294" cy="133" r="8" fill="#6ec6e8" stroke="#ffffff" stroke-width="1.5" />
            <circle class="div-node" cx="262" cy="231" r="8" fill="#eb7634" stroke="#ffffff" stroke-width="1.5" />
            <circle class="div-node" cx="158" cy="231" r="8" fill="#6ec6e8" stroke="#ffffff" stroke-width="1.5" />
            <circle class="div-node" cx="126" cy="133" r="8" fill="#eb7634" stroke="#ffffff" stroke-width="1.5" />
        </g>

        {{-- Malha radial de trincas partindo do centro --}}
        <g class="div-cracks" stroke="#e6f7ff" stroke-width="2.2" stroke-linecap="round">
            <path class="div-crack" d="M210 160 L198 112 L212 48" />
            <path class="div-crack" d="M210 160 L256 132 L328 96" />
            <path class="div-crack" d="M210 160 L264 188 L338 244" />
            <path class="div-crack" d="M210 160 L190 218 L168 286" />
            <path class="div-crack" d="M210 160 L152 174 L82 214" />
            <path class="div-crack" d="M210 160 L154 114 L92 64" />
            <path class="div-crack" d="M198 112 L256 132" stroke="#eb7634" stroke-width="1.6" />
            <path class="div-crack" d="M154 114 L152 174" stroke="#eb7634" stroke-width="1.6" />
        </g>
    </svg>
</div>
