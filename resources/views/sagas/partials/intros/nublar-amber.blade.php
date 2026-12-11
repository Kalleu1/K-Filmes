<div class="saga-intro-overlay saga-intro-nublar" data-saga-intro="nublar-amber" aria-hidden="true">
    <svg class="gate-svg" viewBox="0 0 480 320" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <radialGradient id="gateAmberLight" cx="50%" cy="62%" r="55%">
                <stop offset="0%" stop-color="#fff0b8" />
                <stop offset="42%" stop-color="#ecb238" stop-opacity="0.88" />
                <stop offset="76%" stop-color="#4ab274" stop-opacity="0.34" />
                <stop offset="100%" stop-color="#0a100c" stop-opacity="0" />
            </radialGradient>
            <linearGradient id="gateStoneGrad" x1="80" y1="30" x2="400" y2="290" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#222a23" />
                <stop offset="100%" stop-color="#0f1511" />
            </linearGradient>
        </defs>

        {{-- Luz dourada/âmbar vazando por trás dos portões --}}
        <ellipse class="gate-light" cx="240" cy="192" rx="146" ry="120" fill="url(#gateAmberLight)" />

        {{-- Folhas esquerda e direita do portão --}}
        <g class="gate-door gate-door--left">
            <rect x="136" y="102" width="102" height="192" rx="4" fill="#131914" stroke="#4ab274" stroke-width="1.6" stroke-opacity="0.65" />
            <line x1="168" y1="108" x2="168" y2="288" stroke="#ecb238" stroke-width="1.2" stroke-opacity="0.35" />
            <line x1="202" y1="108" x2="202" y2="288" stroke="#ecb238" stroke-width="1.2" stroke-opacity="0.35" />
            <line x1="142" y1="184" x2="232" y2="184" stroke="#ecb238" stroke-width="2" stroke-opacity="0.5" />
        </g>

        <g class="gate-door gate-door--right">
            <rect x="242" y="102" width="102" height="192" rx="4" fill="#131914" stroke="#4ab274" stroke-width="1.6" stroke-opacity="0.65" />
            <line x1="278" y1="108" x2="278" y2="288" stroke="#ecb238" stroke-width="1.2" stroke-opacity="0.35" />
            <line x1="312" y1="108" x2="312" y2="288" stroke="#ecb238" stroke-width="1.2" stroke-opacity="0.35" />
            <line x1="248" y1="184" x2="338" y2="184" stroke="#ecb238" stroke-width="2" stroke-opacity="0.5" />
        </g>

        {{-- Grande arco de pedra dos portões + colunas laterais --}}
        <g class="gate-arch">
            <path
                d="M92 296 L112 72 L162 46 L318 46 L368 72 L388 296 L346 296 L346 102 L134 102 L134 296 Z"
                fill="url(#gateStoneGrad)"
                stroke="#ecb238"
                stroke-width="2"
                stroke-opacity="0.72"
            />
            <rect x="172" y="60" width="136" height="24" rx="4" fill="#161f18" stroke="#ecb238" stroke-width="1.4" stroke-opacity="0.82" />
            <line x1="186" y1="72" x2="294" y2="72" stroke="#ecb238" stroke-width="2.2" stroke-dasharray="8 6" />
        </g>

        {{-- Tochas laterais acendendo --}}
        <g class="gate-flame gate-flame--left" transform="translate(108, 126)">
            <path d="M0 -24 C9 -12 11 -2 0 4 C-11 -2 -9 -12 0 -24 Z" fill="#ecb238" />
            <path d="M0 -14 C5 -7 5 -1 0 3 C-5 -1 -5 -7 0 -14 Z" fill="#fff4c4" />
        </g>

        <g class="gate-flame gate-flame--right" transform="translate(372, 126)">
            <path d="M0 -24 C9 -12 11 -2 0 4 C-11 -2 -9 -12 0 -24 Z" fill="#ecb238" />
            <path d="M0 -14 C5 -7 5 -1 0 3 C-5 -1 -5 -7 0 -14 Z" fill="#fff4c4" />
        </g>
    </svg>
</div>
