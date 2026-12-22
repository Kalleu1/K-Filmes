import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Tempestade tóxica de areia e fumaça na Estrada da Fúria
    float t = uTime * 0.48;
    float storm1 = fbm(p * vec2(2.1, 3.2) - vec2(t * 1.4, t * 0.35));
    float storm2 = fbm(p * vec2(4.2, 5.5) - vec2(t * 2.1, -t * 0.45) + storm1 * 0.85);
    float dustWall = smoothstep(0.26, 0.84, storm1 * 0.58 + storm2 * 0.48);

    // Clarões elétricos ocasionais dentro da tempestade
    float flashSeed = sin(uTime * 3.7) * sin(uTime * 7.3 + 1.2);
    float lightning = smoothstep(0.84, 0.99, flashSeed) * smoothstep(0.42, 0.82, storm2);

    vec3 dustCol = mix(uPrimaryColor * 0.72, uSecondaryColor, storm2 * 0.55);
    vec3 color = dustCol * dustWall * (0.44 + uAudioEnergy * 0.28)
        + mix(uSecondaryColor, vec3(1.0, 0.96, 0.86), 0.6) * lightning * 0.85;
    float alpha = dustWall * 0.44 + lightning * 0.48;

    // Fagulhas de escapamento V8 varridas pelo vento horizontal
    float emberLayers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= emberLayers) break;
        float scale = 6.5 + l * 4.0;
        vec2 emberUv = vec2(p.x * scale * 0.65 - uTime * (1.5 + l * 0.65), p.y * scale + sin(p.x * 3.0 + uTime) * 0.35);
        vec2 cell = floor(emberUv);
        vec2 f = fract(emberUv) - 0.5;
        vec2 rnd = hash22(cell + l * 17.9);

        if (rnd.x > 0.52) {
            vec2 offset = (rnd - 0.5) * 0.46;
            vec2 d = (f - offset) * vec2(0.55, 1.45);
            float spark = smoothstep(0.085, 0.01, length(d)) * (0.6 + 0.4 * sin(uTime * 8.0 + rnd.y * 10.0));
            color += mix(uPrimaryColor, uSecondaryColor, rnd.y) * spark * (0.95 + uAudioEnergy * 0.35);
            alpha += spark * 0.72;
        }
    }

    // Ignição incandescente seguindo o ponteiro
    float dPtr = length(p - ptr);
    float heatGain = mix(0.35, 0.96, uPointerActive) + uAudioEnergy * 0.34;
    float heatCore = exp(-dPtr * 6.4) * heatGain;
    color += mix(uPrimaryColor, uSecondaryColor, 0.55) * heatCore * 0.82;
    alpha += heatCore * 0.58;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.03;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`;
