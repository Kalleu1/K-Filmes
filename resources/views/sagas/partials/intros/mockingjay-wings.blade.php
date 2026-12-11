<div class="saga-intro-overlay saga-intro-mockingjay" data-saga-intro="mockingjay-wings" aria-hidden="true">
    <svg class="mj-emblem" viewBox="0 0 320 320" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="mjGoldFlame" x1="40" y1="280" x2="280" y2="40" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#e24a2a" />
                <stop offset="48%" stop-color="#f5a834" />
                <stop offset="100%" stop-color="#fff4bf" />
            </linearGradient>
            <linearGradient id="mjWingGrad" x1="160" y1="240" x2="160" y2="62" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#e24a2a" />
                <stop offset="55%" stop-color="#f5a834" />
                <stop offset="100%" stop-color="#ffe9a3" />
            </linearGradient>
            <path id="mj-flame-seed" d="M160 124 C176 142 180 168 160 196 C140 168 144 142 160 124 Z" />
        </defs>

        {{-- Anel externo e anel interno do broche --}}
        <circle
            class="mj-ring"
            cx="160"
            cy="160"
            r="118"
            stroke="url(#mjGoldFlame)"
            stroke-width="6"
            stroke-linecap="round"
            stroke-dasharray="742"
            stroke-dashoffset="742"
            transform="rotate(-90 160 160)"
        />
        <circle
            class="mj-ring-inner"
            cx="160"
            cy="160"
            r="104"
            stroke="url(#mjGoldFlame)"
            stroke-width="1.6"
            stroke-opacity="0.48"
        />

        {{-- Flecha diagonal segurada pelo pássaro --}}
        <g class="mj-arrow">
            <line x1="66" y1="226" x2="256" y2="96" stroke="url(#mjGoldFlame)" stroke-width="3.2" stroke-linecap="round" />
            <polygon points="262,92 246,95 253,107" fill="#fff4bf" />
            <path d="M74 220L60 222L68 232Z" fill="#f5a834" />
        </g>

        {{-- Asa esquerda (abre para cima e para a esquerda em torno do centro 160,168) --}}
        <g class="mj-wing mj-wing--left">
            <path d="M158 168C128 156 90 120 56 76C86 98 118 118 154 140Z" fill="url(#mjWingGrad)" />
            <path d="M154 172C118 168 82 146 48 116C80 132 114 144 150 154Z" fill="url(#mjWingGrad)" fill-opacity="0.92" />
            <path d="M150 176C116 180 86 170 58 152C88 160 118 164 148 166Z" fill="url(#mjGoldFlame)" fill-opacity="0.82" />
            <path d="M148 182C122 192 98 192 78 184C102 184 124 180 146 174Z" fill="#e24a2a" fill-opacity="0.78" />
        </g>

        {{-- Asa direita (abre para cima e para a direita em torno do centro 160,168) --}}
        <g class="mj-wing mj-wing--right">
            <path d="M162 168C192 156 230 120 264 76C234 98 202 118 166 140Z" fill="url(#mjWingGrad)" />
            <path d="M166 172C202 168 238 146 272 116C240 132 206 144 170 154Z" fill="url(#mjWingGrad)" fill-opacity="0.92" />
            <path d="M170 176C204 180 234 170 262 152C232 160 202 164 172 166Z" fill="url(#mjGoldFlame)" fill-opacity="0.82" />
            <path d="M172 182C198 192 222 192 242 184C218 184 196 180 174 174Z" fill="#e24a2a" fill-opacity="0.78" />
        </g>

        {{-- Corpo, cabeça e cauda centrais do Tordo --}}
        <g class="mj-body">
            <path class="mj-body-path" d="M160 108C152 110 148 117 150 126L142 132L152 135C153 152 155 174 152 196L146 244L160 234L174 244L168 196C165 174 167 152 168 134C170 124 176 116 186 113L173 111C169 109 164 108 160 108Z" fill="url(#mjGoldFlame)" />
            <circle class="mj-eye" cx="163" cy="117" r="2.2" fill="#170b0a" />
        </g>
    </svg>
</div>
