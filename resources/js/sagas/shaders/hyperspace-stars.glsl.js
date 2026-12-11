import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 center = (uPointer - 0.5) * vec2(aspect, 1.0) * mix(0.04, 0.14, uPointerActive);
    vec2 dp = p - center;

    // Nebulosa sutil azul/dourada ao fundo
    float nebula = smoothstep(0.35, 0.85, fbm(dp * 2.2 + vec2(uTime * 0.06, -uTime * 0.04)));
    vec3 color = mix(uSecondaryColor, uPrimaryColor, 0.28) * nebula * 0.18;
    float alpha = nebula * 0.14;

    float radius = max(length(dp), 0.001);
    float angle = atan(dp.y, dp.x);
    float streakLen = mix(0.06, 0.24, clamp(uScrollProgress * 0.8 + uAudioEnergy * 0.5, 0.0, 1.0));

    float starLayers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= starLayers) break;
        float spokeCount = 24.0 + l * 14.0;
        float angleGrid = (angle + 3.14159265) / 6.2831853 * spokeCount;
        float spokeId = floor(angleGrid);
        float spokeFrac = fract(angleGrid) - 0.5;

        float seed = hash12(vec2(spokeId + 11.0 * l, 7.7));
        float radialFlow = fract(log(radius + 0.12) * (2.2 + l * 0.65) - uTime * (0.28 + seed * 0.35) + seed * 9.0);

        float starCore = smoothstep(0.14, 0.012, abs(spokeFrac))
            * smoothstep(0.0, streakLen, radialFlow)
            * smoothstep(0.38, streakLen * 0.45, radialFlow);
        float radialMask = smoothstep(0.02, 0.22, radius) * step(0.36, seed);
        float star = starCore * radialMask;

        vec3 starCol = mix(uSecondaryColor * 1.15, mix(uPrimaryColor, vec3(1.0, 0.98, 0.92), 0.65), step(0.55, seed));
        color += starCol * star * (0.82 + uAudioEnergy * 0.35);
        alpha += star * 0.78;
    }

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.03;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`;
