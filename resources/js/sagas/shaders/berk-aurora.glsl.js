import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    vec3 color = vec3(0.0);
    float alpha = 0.0;

    // Cortinas ondulantes de Aurora Boreal nórdica
    float curtains = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float i = 0.0; i < 3.0; i += 1.0) {
        if (i >= curtains) break;
        float freq = 2.1 + i * 0.85;
        float speed = 0.28 + i * 0.12;
        float waveY = 0.06 + i * 0.08 + 0.14 * sin(p.x * freq - uTime * speed + fbm(p * 1.6 + i) * 1.4);

        float distCurtain = p.y - waveY;
        float ridge = exp(-abs(distCurtain) * 12.0);
        float drape = exp(-max(0.0, distCurtain) * 3.8) * step(0.0, distCurtain) * 0.42;
        float intensity = (ridge + drape) * (0.45 + 0.35 * sin(p.x * 1.7 + uTime * 0.4 + i));

        vec3 auroraCol = mix(uPrimaryColor, uSecondaryColor, clamp(i * 0.42 + vUv.y * 0.35, 0.0, 1.0));
        color += auroraCol * intensity * (0.58 + uAudioEnergy * 0.28);
        alpha += intensity * 0.52;
    }

    // Núcleo/rajada de plasma do Fúria da Noite seguindo o ponteiro
    float dPtr = length(p - ptr);
    float plasmaPulse = 0.85 + 0.15 * sin(uTime * 6.5);
    float plasmaCore = exp(-dPtr * 7.5) * (mix(0.35, 0.95, uPointerActive) + uAudioEnergy * 0.4) * plasmaPulse;
    float plasmaRing = exp(-abs(dPtr - (0.08 + uAudioEnergy * 0.04)) * 38.0) * (0.28 + uAudioEnergy * 0.45);

    vec3 plasmaTint = mix(uSecondaryColor, vec3(0.84, 0.92, 1.0), 0.55);
    color += plasmaTint * (plasmaCore * 0.85 + plasmaRing * 0.65);
    alpha += plasmaCore * 0.68 + plasmaRing * 0.52;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.025;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
