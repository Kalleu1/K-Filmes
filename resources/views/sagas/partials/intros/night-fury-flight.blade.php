<div class="saga-intro-overlay saga-intro-dragon" data-saga-intro="night-fury-flight" aria-hidden="true">
    <svg class="nf-svg" viewBox="0 0 900 260" preserveAspectRatio="xMidYMid meet" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="nfPlasmaGrad" x1="0" y1="130" x2="900" y2="128" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#62b2ff" stop-opacity="0" />
                <stop offset="55%" stop-color="#a860ff" stop-opacity="0.72" />
                <stop offset="100%" stop-color="#e8f3ff" />
            </linearGradient>
            <radialGradient id="nfBurstGrad" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="32%" stop-color="#b87aff" stop-opacity="0.88" />
                <stop offset="72%" stop-color="#62b2ff" stop-opacity="0.3" />
                <stop offset="100%" stop-color="#080e18" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Rastro fino horizontal com arco rasante sutil de ponta a ponta --}}
        <path
            class="nf-trail"
            d="M-50 142 Q450 108 950 124"
            stroke="url(#nfPlasmaGrad)"
            stroke-width="2.6"
            stroke-linecap="round"
        />

        {{-- Breve clarão sônico no meio da passagem --}}
        <circle class="nf-plasma-burst" cx="450" cy="129" r="36" fill="url(#nfBurstGrad)" />

        {{-- Dragão pequeno de perfil lateral apontando para a direita (centrado em 0,0) --}}
        <g class="nf-dragon">
            {{-- Asa distante (atrás do dorso) --}}
            <g class="nf-wing nf-wing--far">
                <path d="M-2 -3 C-10 -26 -24 -34 -34 -24 C-28 -14 -20 -6 -10 -2 Z" fill="#182236" stroke="#62b2ff" stroke-width="0.9" stroke-opacity="0.55" />
            </g>

            {{-- Cauda fina à esquerda + prótese vermelha --}}
            <path d="M-12 0 L-36 -2 L-42 -7 L-38 1 L-44 6 L-34 3 L-12 3 Z" fill="#121826" />
            <path d="M-36 2 L-45 7 L-37 4 Z" fill="#d93829" />

            {{-- Corpo esguio e cabeça de perfil à direita --}}
            <path d="M-14 2 C-6 -4 8 -4 18 -2 L26 -6 L22 -2 L30 -3 L35 1 C33 5 26 6 20 5 C10 6 -4 6 -14 2 Z" fill="#141b29" stroke="#8fc5ff" stroke-width="0.9" stroke-opacity="0.72" />
            <circle cx="29" cy="0.2" r="1.3" fill="#7cf572" />

            {{-- Asa principal (frente) batendo na horizontal --}}
            <g class="nf-wing nf-wing--near">
                <path d="M4 -2 C-2 -32 -22 -42 -36 -30 C-28 -16 -18 -6 -6 0 Z" fill="#101724" stroke="#a860ff" stroke-width="1" stroke-opacity="0.75" />
            </g>
        </g>
    </svg>
</div>
