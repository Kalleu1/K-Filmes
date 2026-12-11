import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    vec2 dp = p - (ptr * 0.16);
    float radius = max(length(dp), 0.001);
    float angle = length(dp) > 0.001 ? atan(dp.y, dp.x) : 0.0;

    // Ranhuras helicoidais clássicas do cano da arma (Gunbarrel Rifling)
    float spiral = sin(angle * 8.0 + log(radius + 0.08) * 13.0 - uTime * 0.55);
    float groove = smoothstep(-0.15, 0.85, spiral);
    float grooveEdge = exp(-abs(spiral) * 6.5);

    // Íris central limpa para preservar legibilidade do título e logo
    float barrelMask = smoothstep(0.11, 0.22, radius);
    float ptrGlow = exp(-length(p - ptr) * 2.4) * (mix(0.28, 0.85, uPointerActive) + uAudioEnergy * 0.25);

    // Vinheta carmesim sutil nas bordas
    float crimsonRim = smoothstep(0.32, 0.88, radius) * 0.22;
    float irisRing = exp(-abs(radius - 0.18) * 90.0) * (0.45 + uAudioEnergy * 0.25);

    vec3 steelGold = mix(vec3(0.76, 0.79, 0.86), uPrimaryColor, 0.45 + ptrGlow * 0.45);
    vec3 color = steelGold * (groove * 0.24 + grooveEdge * 0.32) * barrelMask
        + uPrimaryColor * irisRing
        + uSecondaryColor * crimsonRim * (0.55 + uAudioEnergy * 0.35);

    float alpha = (groove * 0.22 + grooveEdge * 0.28) * barrelMask + irisRing * 0.65 + crimsonRim * 0.42;
    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.025;

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
