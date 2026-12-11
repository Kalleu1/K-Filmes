<div class="saga-intro-overlay saga-intro-coin" data-saga-intro="continental-coin" aria-hidden="true">
    <svg class="coin-svg" viewBox="0 0 320 320" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <radialGradient id="coinNeonBg" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#ec4498" stop-opacity="0.65" />
                <stop offset="52%" stop-color="#38c4f5" stop-opacity="0.34" />
                <stop offset="100%" stop-color="#0c0914" stop-opacity="0" />
            </radialGradient>
            <linearGradient id="coinGoldMetal" x1="64" y1="64" x2="256" y2="256" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#fff0ba" />
                <stop offset="48%" stop-color="#e3ad42" />
                <stop offset="100%" stop-color="#8b5a14" />
            </linearGradient>
        </defs>

        {{-- Halo neon magenta/ciano do Continental --}}
        <circle class="coin-neon-halo" cx="160" cy="160" r="142" fill="url(#coinNeonBg)" />

        {{-- Moeda de ouro da Alta Cúpula --}}
        <g class="coin-disc">
            <circle cx="160" cy="160" r="88" fill="#181210" stroke="url(#coinGoldMetal)" stroke-width="8" />
            <circle cx="160" cy="160" r="72" stroke="#f6cb6e" stroke-width="1.8" stroke-dasharray="6 5" />
            <circle cx="160" cy="160" r="56" stroke="url(#coinGoldMetal)" stroke-width="2" />

            {{-- Emblema geométrico central da Cúpula (coroa / escudo) --}}
            <path d="M132 146 L142 126 L160 138 L178 126 L188 146 Z" fill="url(#coinGoldMetal)" />
            <path d="M132 152 L188 152 L182 182 L160 198 L138 182 Z" fill="url(#coinGoldMetal)" fill-opacity="0.88" />
            <circle cx="160" cy="168" r="7" fill="#181210" stroke="#fff0ba" stroke-width="1.4" />

            {{-- Faixa especular metálica --}}
            <rect class="coin-sheen" x="88" y="148" width="144" height="18" rx="9" fill="#ffffff" fill-opacity="0.28" transform="rotate(-28 160 160)" />
        </g>
    </svg>
</div>
