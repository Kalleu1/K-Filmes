<div class="saga-intro-overlay saga-intro-batsignal" data-saga-intro="bat-signal" aria-hidden="true">
    <svg class="batsignal-svg" viewBox="0 0 420 340" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="batBeamGrad" x1="40" y1="330" x2="210" y2="148" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#7aaee0" stop-opacity="0.48" />
                <stop offset="100%" stop-color="#d7ecff" stop-opacity="0.06" />
            </linearGradient>
            <radialGradient id="batDiscGrad" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#eef6ff" stop-opacity="0.92" />
                <stop offset="72%" stop-color="#7aaee0" stop-opacity="0.72" />
                <stop offset="100%" stop-color="#090c12" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Feixe cônico de holofote subindo no céu de Gotham --}}
        <polygon class="bat-beam" points="18,340 94,340 318,148 102,148" fill="url(#batBeamGrad)" />

        {{-- Disco luminoso no céu --}}
        <ellipse class="bat-disc" cx="210" cy="148" rx="116" ry="76" fill="url(#batDiscGrad)" />

        {{-- Silhueta do símbolo no centro do holofote --}}
        <path
            class="bat-emblem"
            d="M210 120 L216 131 C224 128 232 120 236 114 C236 126 244 134 268 128 C258 140 258 152 266 164 C246 156 232 162 224 172 C220 164 214 164 210 178 C206 164 200 164 196 172 C188 162 174 156 154 164 C162 152 162 140 152 128 C176 134 184 126 184 114 C188 120 196 128 204 131 Z"
            fill="#090c12"
        />
    </svg>
</div>
