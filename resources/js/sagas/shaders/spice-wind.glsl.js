import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float t = uTime * 0.36;
    float horizonMask = smoothstep(0.55, 0.0, vUv.y);
    float heatWave = sin(vUv.y * 38.0 - uTime * 3.4 + fbm(p * 4.0) * 4.0) * 0.012 * horizonMask;

    vec2 windUv = vec2(p.x * 1.4 - t * 1.15, p.y * 2.6 + sin(p.x * 1.5 - t) * 0.15 + heatWave);
    float sandBands = smoothstep(0.32, 0.84, fbm(windUv));
    float ptrSwirl = exp(-length(p - ptr) * 2.6) * 0.28;

    vec3 color = uPrimaryColor * sandBands * (0.28 + horizonMask * 0.18 + ptrSwirl);
    float alpha = sandBands * (0.26 + horizonMask * 0.14);

    float layers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= layers) break;
        float scale = 9.0 + l * 6.0;
        float speed = 0.9 + l * 0.45;
        vec2 gridUv = p * scale + vec2(-uTime * speed, sin(p.x * 2.0 + l) * 0.35 - uTime * 0.12);
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 31.3);
        vec2 delta = f - (rnd - 0.5) * 0.62;
        delta.x *= 0.65;

        float shimmer = 0.5 + 0.5 * sin(uTime * 3.8 + rnd.x * 18.0);
        float isSpice = step(0.62, rnd.y);
        float radius = mix(0.035, 0.08, rnd.x) * (1.0 + uAudioEnergy * 0.3);
        float dotGlow = smoothstep(radius, radius * 0.1, length(delta)) * shimmer * step(0.32, rnd.x);

        vec3 pCol = mix(uPrimaryColor * 1.05, uSecondaryColor * 1.35, isSpice);
        color += pCol * dotGlow * (isSpice > 0.5 ? 1.1 : 0.72);
        alpha += dotGlow * (isSpice > 0.5 ? 0.85 : 0.55);
    }

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.035;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`;
