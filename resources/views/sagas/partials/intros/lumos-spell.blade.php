<div class="saga-intro-overlay saga-intro-lumos" data-saga-intro="lumos-spell" aria-hidden="true">
    <svg class="lumos-svg" viewBox="0 0 420 320" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <radialGradient id="lumosCoreGrad" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="28%" stop-color="#fff0b8" stop-opacity="0.92" />
                <stop offset="64%" stop-color="#eab848" stop-opacity="0.4" />
                <stop offset="100%" stop-color="#0b0e18" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Arco mágico do movimento da varinha --}}
        <path
            class="lumos-arc"
            d="M90 232 C125 142 205 112 246 154 C268 176 244 204 210 160"
            stroke="#fff0b8"
            stroke-width="3.2"
            stroke-linecap="round"
        />

        {{-- Ponta luminosa da varinha percorrendo o arco --}}
        <circle class="lumos-wand-tip" r="5" fill="#ffffff" />

        {{-- Halo luminoso central do feitiço Lumos Maxima --}}
        <circle class="lumos-halo" cx="210" cy="158" r="118" fill="url(#lumosCoreGrad)" />

        {{-- Estrela de luz central --}}
        <g class="lumos-star" transform="translate(210, 158)">
            <path d="M0 -64 L7 -9 L64 0 L7 9 L0 64 L-7 9 L-64 0 L-7 -9 Z" fill="#ffffff" />
            <path d="M0 -34 L4 -4 L34 0 L4 4 L0 34 L-4 4 L-34 0 L-4 -4 Z" transform="rotate(45)" fill="#fff0b8" fill-opacity="0.9" />
            <circle r="10" fill="#ffffff" />
        </g>

        {{-- Faíscas orbitais --}}
        <g class="lumos-sparks" fill="#ffeaa3">
            <circle cx="152" cy="118" r="2.8" />
            <circle cx="272" cy="112" r="2.4" />
            <circle cx="268" cy="204" r="3.2" />
            <circle cx="146" cy="196" r="2.2" />
            <circle cx="210" cy="84" r="2.6" />
        </g>
    </svg>
</div>
