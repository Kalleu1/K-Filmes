<div class="saga-intro-overlay saga-intro-scooby" data-saga-intro="scooby-shadow-chase" aria-hidden="true">
    <div class="scooby-chase-stage">
        {{-- Silhueta do chão / colina sombria na base do banner --}}
        <div class="scooby-ground-ridge"></div>

        {{-- Sombra do monstro perseguindo da direita para a esquerda --}}
        <svg class="scooby-monster" viewBox="0 0 220 176" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse class="scooby-monster-floor" cx="116" cy="166" rx="74" ry="7" fill="#03050a" fill-opacity="0.72" />

            <g class="scooby-monster-body">
                {{-- Capa esvoaçante rasgada para trás (+X) --}}
                <path
                    class="scooby-monster-cape"
                    d="M112 36 C148 34 186 48 214 68 L194 82 L212 102 L186 112 L204 134 C174 136 146 132 124 126 Z"
                    fill="#05070d"
                    fill-opacity="0.9"
                />

                {{-- Tronco corcunda + chifres/capuz sombrio + pernas em passada --}}
                <path
                    d="M84 32 L72 12 L92 24 L104 8 L108 26 C126 30 142 48 144 76 C146 98 140 116 132 128 L154 162 L138 164 L118 134 L100 134 L82 164 L66 162 L88 122 C80 104 78 78 84 56 C74 54 68 46 72 38 Z"
                    fill="#05070d"
                    stroke="#92e44e"
                    stroke-opacity="0.14"
                    stroke-width="1.1"
                />

                {{-- Braços com garras esticados para a esquerda (-X) tentando alcançar o Scooby --}}
                <g class="scooby-monster-arms">
                    <path
                        d="M88 56 C64 50 40 52 18 60 L8 53 L14 64 L4 68 L16 71 L10 80 L24 72 C46 68 68 68 88 72 Z"
                        fill="#05070d"
                        stroke="#a46cf6"
                        stroke-opacity="0.16"
                        stroke-width="1"
                    />
                    <path
                        d="M84 76 C60 76 38 82 20 92 L10 88 L16 97 L8 103 L20 103 L16 111 L28 102 C46 95 66 91 86 90 Z"
                        fill="#05070d"
                    />
                </g>
            </g>
        </svg>

        {{-- Sombra do Scooby-Doo galopando em disparada da direita para a esquerda no chão --}}
        <svg class="scooby-runner" viewBox="0 0 236 142" fill="none" xmlns="http://www.w3.org/2000/svg">
            {{-- Sombra de contato direta das patas no chão --}}
            <ellipse class="scooby-contact-shadow" cx="114" cy="133" rx="68" ry="6" fill="#020408" fill-opacity="0.82" />

            {{-- Nuvens sutis de poeira em sombra levantadas no chão atrás das patas (+X) --}}
            <circle class="scooby-dust scooby-dust--1" cx="176" cy="129" r="7" fill="#070b13" fill-opacity="0.7" />
            <circle class="scooby-dust scooby-dust--2" cx="194" cy="125" r="10" fill="#070b13" fill-opacity="0.55" />
            <circle class="scooby-dust scooby-dust--3" cx="212" cy="128" r="6" fill="#070b13" fill-opacity="0.45" />

            <g class="scooby-dog">
                {{-- Pata dianteira de trás (ombro em 82,86) --}}
                <g class="scooby-leg scooby-leg--front-far">
                    <path d="M78 84 L64 110 L48 124 L51 131 L62 128 L74 113 L88 88 Z" fill="#04060b" />
                </g>

                {{-- Pata traseira de trás (quadril em 154,82) --}}
                <g class="scooby-leg scooby-leg--back-far">
                    <path d="M148 78 C156 92 166 104 176 114 L190 126 L186 132 L173 128 L158 111 L142 88 Z" fill="#04060b" />
                </g>

                {{-- Rabo esguio de Dogue Alemão esticado pelo vento (+X) --}}
                <g class="scooby-tail">
                    <path
                        d="M163 72 C179 65 196 54 210 41 C213 45 199 61 181 73 C173 78 166 78 163 72 Z"
                        fill="#05070d"
                    />
                </g>

                {{-- Tronco arqueado de Dogue Alemão + pescoço inclinado na corrida + cabeça de perfil à esquerda --}}
                <path
                    d="M68 78 C74 63 98 59 125 64 C145 68 158 65 166 73 C170 81 164 91 149 92 C131 89 113 96 90 98 C75 99 66 90 68 78 Z"
                    fill="#05070d"
                    stroke="#92e44e"
                    stroke-opacity="0.16"
                    stroke-width="1"
                />

                {{-- Pescoço, focinho quadrado característico do Scooby e boca entreaberta de susto --}}
                <path
                    d="M54 58 L67 84 L85 77 L71 41 C66 30 55 29 48 40 C35 40 23 43 20 50 C19 56 26 60 39 60 L44 60 C35 64 31 69 37 72 C44 74 51 67 55 61 Z"
                    fill="#05070d"
                    stroke="#92e44e"
                    stroke-opacity="0.16"
                    stroke-width="1"
                />

                {{-- Orelhas compridas voando para trás (+X) --}}
                <g class="scooby-ears">
                    <path d="M66 33 C79 20 98 18 111 26 C103 33 87 36 70 38 Z" fill="#05070d" />
                    <path d="M69 37 C84 28 102 29 114 38 C104 42 88 43 72 42 Z" fill="#05070d" />
                </g>

                {{-- Coleira + plaquinha losango clássica (em silhueta escura com leve contorno) --}}
                <path d="M55 60 L75 54 L78 60 L57 66 Z" fill="#080c16" stroke="#92e44e" stroke-opacity="0.28" stroke-width="0.9" />
                <polygon class="scooby-tag" points="54,65 48,72 54,79 60,72" fill="#080c16" stroke="#92e44e" stroke-opacity="0.34" stroke-width="0.9" />

                {{-- Pata dianteira da frente (ombro em 82,86) --}}
                <g class="scooby-leg scooby-leg--front-near">
                    <path d="M77 84 L68 110 L54 126 L58 132 L69 128 L79 112 L89 88 Z" fill="#05070d" />
                </g>

                {{-- Pata traseira da frente (quadril em 154,82) --}}
                <g class="scooby-leg scooby-leg--back-near">
                    <path d="M146 78 C153 93 161 106 170 117 L183 127 L179 133 L166 129 L153 113 L139 88 Z" fill="#05070d" />
                </g>
            </g>
        </svg>
    </div>
</div>
