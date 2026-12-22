import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    vec3 color = vec3(0.0);
    float alpha = 0.0;

    // Fitas acetinadas de balé encantado (rosa real e dourado tiara)
    float ribbonCount = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float i = 0.0; i < 3.0; i += 1.0) {
        if (i >= ribbonCount) break;
        float wave = sin(p.x * (2.6 + i * 0.7) - uTime * (0.42 + i * 0.14) + i * 1.7) * 0.16;
        wave += (fbm(p * 1.8 + vec2(uTime * 0.15, i)) - 0.5) * 0.12;
        float distRibbon = abs(p.y - (-0.08 + i * 0.11 + wave));
        float silk = exp(-distRibbon * 18.0) * 0.42 + exp(-distRibbon * 4.5) * 0.14;

        vec3 silkCol = mix(uPrimaryColor, uSecondaryColor, clamp(0.3 + i * 0.32 + sin(uTime * 0.5 + p.x) * 0.2, 0.0, 1.0));
        color += silkCol * silk * (0.65 + uAudioEnergy * 0.35);
        alpha += silk * 0.46;
    }

    // Poeira de cristal e estrelas de 4 pontas cintilando
    float layers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= layers) break;
        float scale = 6.2 + l * 3.8;
        vec2 gridUv = p * scale + vec2(sin(uTime * 0.18 + l) * 0.4, -uTime * (0.18 + l * 0.08));
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 23.4);

        if (rnd.y > 0.44) {
            vec2 offset = (rnd - 0.5) * 0.56;
            vec2 d = f - offset;
            float dist = length(d);
            float twinkle = 0.35 + 0.65 * pow(0.5 + 0.5 * sin(uTime * (2.4 + rnd.x * 2.6) + rnd.y * 15.0), 2.0);

            // Brilho em cruz de diamante
            float crossFlare = (exp(-abs(d.x) * 42.0) * exp(-abs(d.y) * 9.0)
                + exp(-abs(d.y) * 42.0) * exp(-abs(d.x) * 9.0)) * step(dist, 0.24);
            float core = smoothstep(0.075, 0.008, dist);
            float star = (core + crossFlare * 0.75) * twinkle * (1.0 + uAudioEnergy * 0.35);

            vec3 starCol = mix(uSecondaryColor, vec3(1.0, 0.94, 0.98), 0.45 + rnd.x * 0.35);
            starCol = mix(uPrimaryColor, starCol, 0.65);
            color += starCol * star * 0.88;
            alpha += star * 0.68;
        }
    }

    // Halo de varinha mágica acompanhando o ponteiro
    float dPtr = length(p - ptr);
    float wandStrength = mix(0.38, 0.98, uPointerActive) + uAudioEnergy * 0.28;
    float wandCore = exp(-dPtr * 7.2) * wandStrength;
    float wandRing = exp(-abs(dPtr - 0.085) * 36.0) * wandStrength * 0.45;
    color += mix(uSecondaryColor, vec3(1.0, 0.95, 0.98), 0.55) * wandCore * 0.82 + uPrimaryColor * wandRing;
    alpha += wandCore * 0.62 + wandRing * 0.45;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.024;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
