import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float t = uTime * 0.16;
    float drift = fbm(p * 2.0 + vec2(t, -t * 0.5));
    float mist = smoothstep(0.3, 0.85, drift);

    float ptrGlow = exp(-length(p - ptr) * 2.2) * (0.24 + uAudioEnergy * 0.16) * mix(0.45, 1.0, uPointerActive);
    float edgeGlow = smoothstep(0.95, 0.1, length(p));

    vec3 tint = mix(uSecondaryColor, uPrimaryColor, mist);
    vec3 color = tint * (mist * 0.22 + ptrGlow * 0.85) * edgeGlow;
    float alpha = (mist * 0.22 + ptrGlow * 0.36);

    float grain = (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.04;
    color += grain;

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.85));
}
`;
