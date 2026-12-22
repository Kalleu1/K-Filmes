<div class="saga-intro-overlay saga-intro-barbie" data-saga-intro="royal-tiara-wand" aria-hidden="true">
    <svg class="barbie-tiara-svg" viewBox="0 0 360 280" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="barbieGoldPink" x1="60" y1="60" x2="300" y2="220" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#fde68a" />
                <stop offset="50%" stop-color="#f484bc" />
                <stop offset="100%" stop-color="#fff1f9" />
            </linearGradient>
            <radialGradient id="barbieHaloGrad" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#fff5fb" stop-opacity="0.9" />
                <stop offset="45%" stop-color="#f484bc" stop-opacity="0.45" />
                <stop offset="100%" stop-color="#140b16" stop-opacity="0" />
            </radialGradient>
        </defs>

        <circle class="bt-halo" cx="180" cy="142" r="108" fill="url(#barbieHaloGrad)" />

        {{-- Fita encantada desenhada pela varinha --}}
        <path
            class="bt-ribbon"
            d="M68 188 C96 214 140 218 180 198 C220 218 264 214 292 188"
            stroke="url(#barbieGoldPink)"
            stroke-width="2.6"
            stroke-linecap="round"
        />

        {{-- Tiara real de cristal dos clássicos animados --}}
        <g class="bt-crown">
            <path
                class="bt-crown-arch"
                d="M86 176 C118 164 242 164 274 176 L260 132 L224 154 L202 108 L180 78 L158 108 L136 154 L100 132 Z"
                stroke="url(#barbieGoldPink)"
                stroke-width="3"
                stroke-linejoin="round"
                fill="rgba(244, 132, 188, 0.12)"
            />
            {{-- Joia diamante coração central --}}
            <path
                class="bt-gem-heart"
                d="M180 152 C180 152 163 139 163 128 C163 121 169 117 175 119 C178 120 180 123 180 123 C180 123 182 120 185 119 C191 117 197 121 197 128 C197 139 180 152 180 152 Z"
                fill="#f484bc"
                stroke="#fde68a"
                stroke-width="1.8"
            />
            <polygon class="bt-gem-top" points="180,64 186,74 180,84 174,74" fill="#fff6d6" />
        </g>

        {{-- Estrelas cintilantes de 4 pontas --}}
        <g class="bt-sparks">
            <path class="bt-spark" d="M180 38 L184 50 L196 54 L184 58 L180 70 L176 58 L164 54 L176 50 Z" fill="#fff7e0" />
            <path class="bt-spark" d="M98 88 L101 97 L110 100 L101 103 L98 112 L95 103 L86 100 L95 97 Z" fill="#ffd1e8" />
            <path class="bt-spark" d="M262 88 L265 97 L274 100 L265 103 L262 112 L259 103 L250 100 L259 97 Z" fill="#fde68a" />
            <path class="bt-spark" d="M126 62 L128 68 L134 70 L128 72 L126 78 L124 72 L118 70 L124 68 Z" fill="#ffffff" />
            <path class="bt-spark" d="M234 62 L236 68 L242 70 L236 72 L234 78 L232 72 L226 70 L232 68 Z" fill="#ffffff" />
        </g>
    </svg>
</div>
