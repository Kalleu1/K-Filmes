<div class="saga-intro-overlay saga-intro-ring" data-saga-intro="one-ring-fire" aria-hidden="true">
    <svg class="one-ring-svg" viewBox="0 0 340 340" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <radialGradient id="ringForgeGlow" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#f0b042" stop-opacity="0" />
                <stop offset="58%" stop-color="#e05c2e" stop-opacity="0.55" />
                <stop offset="82%" stop-color="#f0b042" stop-opacity="0.18" />
                <stop offset="100%" stop-color="#100c0a" stop-opacity="0" />
            </radialGradient>
            <linearGradient id="oneRingGold" x1="60" y1="60" x2="280" y2="280" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#fff0b8" />
                <stop offset="48%" stop-color="#f0b042" />
                <stop offset="100%" stop-color="#a86416" />
            </linearGradient>
        </defs>

        {{-- Brilho quente da forja --}}
        <circle class="ring-glow" cx="170" cy="170" r="144" fill="url(#ringForgeGlow)" />

        {{-- Banda metálica dourada do Um Anel --}}
        <g class="ring-band">
            <circle cx="170" cy="170" r="96" stroke="url(#oneRingGold)" stroke-width="24" />
            <circle cx="170" cy="170" r="108" stroke="#fff3c8" stroke-width="1.2" stroke-opacity="0.55" />
            <circle cx="170" cy="170" r="84" stroke="#804610" stroke-width="1.4" stroke-opacity="0.7" />
        </g>

        {{-- Inscrição rúnica flamejante percorrendo a banda --}}
        <circle
            class="ring-fire-stroke"
            cx="170"
            cy="170"
            r="96"
            stroke="#ffae38"
            stroke-width="6"
            stroke-linecap="round"
            stroke-dasharray="604"
            stroke-dashoffset="604"
            transform="rotate(-90 170 170)"
        />

        {{-- Glifos rúnicos estilizados em fogo --}}
        <g class="ring-runes" stroke="#fff4c4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M158 72 C164 66 176 66 182 72 M170 67 L170 79" />
            <path d="M234 98 C242 98 248 106 244 114 M236 108 L248 102" />
            <path d="M266 160 C272 166 272 178 264 182 M260 170 L272 170" />
            <path d="M236 232 C236 240 228 246 220 242 M224 234 L232 244" />
            <path d="M160 266 C168 272 176 272 184 266 M172 260 L172 272" />
            <path d="M98 236 C94 228 100 220 108 222 M96 228 L108 234" />
            <path d="M74 162 C68 170 68 178 76 184 M70 172 L82 172" />
            <path d="M102 100 C106 94 116 94 120 102 M104 106 L116 98" />
        </g>
    </svg>
</div>
