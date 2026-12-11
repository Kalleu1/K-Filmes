import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float t = uTime * 0.24;
    float mist = smoothstep(0.32, 0.85, fbm(p * 2.6 + vec2(t * 0.4, -t * 0.25)));

    // Holofote noir sutil seguindo o ponteiro
    float dist = length(p - ptr);
    float beaconStrength = mix(0.55, 0.98, uPointerActive) + uAudioEnergy * 0.2;
    float beacon = exp(-dist * 2.2) * beaconStrength;

    vec3 color = uPrimaryColor * mist * (0.16 + beacon * 0.42);
    float alpha = mist * 0.18 + beacon * 0.22;

    float rainLayers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= rainLayers) break;
        float speed = 1.85 + l * 0.65;
        vec2 rainP = vec2(p.x + p.y * 0.22, p.y);
        vec2 gridUv = vec2(rainP.x * (26.0 + l * 14.0), rainP.y * (3.2 + l * 1.1) + uTime * speed);
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv);
        vec2 rnd = hash22(cell + l * 17.3);

        float xPos = 0.2 + rnd.x * 0.6;
        float lineDist = abs(f.x - xPos);
        float dropHead = smoothstep(0.0, 0.65, f.y) * smoothstep(1.0, 0.72, f.y);
        float drop = smoothstep(0.08, 0.008, lineDist) * dropHead * step(0.45, rnd.y);

        float glint = exp(-dist * 1.9) * 0.65 + 0.35;
        vec3 rainCol = mix(uPrimaryColor, uSecondaryColor, rnd.x * 0.25 * beacon);
        color += rainCol * drop * glint * (0.58 + uAudioEnergy * 0.25);
        alpha += drop * glint * 0.48;
    }

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.035;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`;
