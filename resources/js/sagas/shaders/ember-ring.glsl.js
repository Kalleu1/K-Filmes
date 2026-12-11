import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float t = uTime * 0.25;
    float smoke1 = fbm(p * 2.1 + vec2(t * 0.35, -t * 0.55));
    float smoke2 = fbm(p * 3.9 - vec2(t * 0.25, t * 0.45) + smoke1 * 0.35);
    float volcanicGlow = smoothstep(0.3, 0.85, smoke1 * 0.55 + smoke2 * 0.45) * smoothstep(0.95, 0.0, vUv.y);

    // Anel sutil do Um Anel ao redor do ponteiro
    float dist = length(p - ptr);
    float ringRadius = 0.14 + sin(uTime * 1.4) * 0.008 + uAudioEnergy * 0.025;
    float ringBoost = mix(0.45, 0.95, uPointerActive) + uAudioEnergy * 0.25;
    float ringBand = exp(-abs(dist - ringRadius) * 24.0) * ringBoost;
    float ringHalo = exp(-dist * 2.3) * 0.24 * ringBoost;

    vec3 color = uSecondaryColor * volcanicGlow * 0.32
        + mix(uSecondaryColor, uPrimaryColor, 0.82) * ringBand * 0.92
        + uPrimaryColor * ringHalo;
    float alpha = volcanicGlow * 0.22 + ringBand * 0.65 + ringHalo * 0.35;

    float emberLayers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= emberLayers) break;
        float scale = 8.0 + l * 5.0;
        float speed = 0.38 + l * 0.22;
        vec2 gridUv = vec2(p.x * scale, p.y * scale - uTime * speed);
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 23.1);

        vec2 offset = (rnd - 0.5) * 0.6;
        offset.x += sin(uTime * (1.8 + rnd.x) + rnd.y * 6.28) * 0.14;

        float emberRadius = mix(0.032, 0.075, rnd.x) * (1.0 + uAudioEnergy * 0.28);
        float flicker = 0.5 + 0.5 * sin(uTime * (3.2 + rnd.y * 3.0) + rnd.x * 14.0);
        float ember = smoothstep(emberRadius, emberRadius * 0.14, length(f - offset)) * flicker * step(0.46, rnd.y);

        vec3 emberCol = mix(uSecondaryColor, uPrimaryColor, rnd.x * 0.75);
        color += emberCol * ember * 1.05;
        alpha += ember * 0.78;
    }

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.035;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`;
