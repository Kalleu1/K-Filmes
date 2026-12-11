<div class="saga-intro-overlay saga-intro-saber" data-saga-intro="lightsaber-ignition" aria-hidden="true">
    <svg class="saber-svg" viewBox="0 0 640 160" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="saberBladeHalo" x1="158" y1="80" x2="612" y2="80" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#7fd0ff" />
                <stop offset="70%" stop-color="#48a8ff" />
                <stop offset="100%" stop-color="#48a8ff" stop-opacity="0" />
            </linearGradient>
            <radialGradient id="saberFlashGrad" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="35%" stop-color="#7fd0ff" stop-opacity="0.88" />
                <stop offset="100%" stop-color="#080b14" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Flash no emissor no momento da ignição --}}
        <circle class="saber-flash" cx="164" cy="80" r="46" fill="url(#saberFlashGrad)" />

        {{-- Lâmina azul com núcleo branco (cresce em scaleX a partir do emissor em x=162) --}}
        <g class="saber-blade">
            <rect x="160" y="66" width="448" height="28" rx="14" fill="url(#saberBladeHalo)" fill-opacity="0.58" />
            <rect x="160" y="73" width="442" height="14" rx="7" fill="#78c4ff" fill-opacity="0.88" />
            <rect x="162" y="76.5" width="434" height="7" rx="3.5" fill="#ffffff" />
        </g>

        {{-- Empunhadura metálica detalhada --}}
        <g class="saber-hilt">
            <rect x="44" y="69" width="108" height="22" rx="4" fill="#2b3242" stroke="#a6b6d4" stroke-width="1.6" />
            <rect x="52" y="67" width="26" height="26" rx="2" fill="#171b24" stroke="#64748b" stroke-width="1.2" />
            <rect x="94" y="65" width="16" height="30" rx="2" fill="#c79e3b" />
            <rect x="142" y="65" width="20" height="30" rx="3" fill="#cfd8e8" stroke="#64748b" stroke-width="1.2" />
            <line x1="158" y1="64" x2="162" y2="64" stroke="#ffffff" stroke-width="2" />
        </g>
    </svg>
</div>
