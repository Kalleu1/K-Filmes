import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float t = uTime * 0.22;
    float mist1 = fbm(p * 2.2 + vec2(t, -t * 0.45));
    float mist2 = fbm(p * 3.8 - vec2(t * 0.7, t * 0.35) + mist1 * 0.45);
    float mist = smoothstep(0.28, 0.82, mist1 * 0.6 + mist2 * 0.45);

    // Lumos wand beam following pointer / touch
    float dist = length(p - ptr);
    float wandBoost = mix(0.68, 1.15, uPointerActive) + uAudioEnergy * 0.22;
    float lumosCore = exp(-dist * 5.2) * wandBoost;
    float lumosHalo = exp(-dist * 1.95) * (0.42 + uAudioEnergy * 0.18);

    float angle = atan(p.y - ptr.y, p.x - ptr.x);
    float rays = 0.5 + 0.5 * sin(angle * 7.0 + uTime * 0.7) * cos(angle * 4.0 - uTime * 0.45);
    float rayGlow = exp(-dist * 2.5) * rays * 0.24 * wandBoost;

    vec3 mistColor = mix(uSecondaryColor * 0.55, uPrimaryColor, smoothstep(0.75, 0.08, dist));
    vec3 coreWhite = mix(uPrimaryColor, vec3(1.0, 0.97, 0.88), 0.72);

    vec3 color = mistColor * mist * (0.22 + lumosHalo * 0.95)
        + coreWhite * lumosCore * 0.95
        + uPrimaryColor * (lumosHalo + rayGlow);
    float alpha = mist * 0.24 + lumosCore * 0.7 + lumosHalo * 0.45 + rayGlow * 0.4;

    float sparkLayers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= sparkLayers) break;
        float scale = 7.0 + l * 4.5;
        vec2 gridUv = p * scale + vec2(l * 3.1, -uTime * (0.22 + l * 0.1));
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 19.7);
        vec2 offset = (rnd - 0.5) * 0.65;
        offset.x += sin(uTime * 1.3 + rnd.y * 6.28) * 0.12;

        float d = length(f - offset);
        float twinkle = 0.45 + 0.55 * sin(uTime * (2.2 + rnd.x * 2.5) + rnd.y * 12.0);
        float radius = mix(0.045, 0.085, rnd.x) * (1.0 + uAudioEnergy * 0.35);
        float spark = smoothstep(radius, radius * 0.12, d) * twinkle * step(0.42, rnd.y);

        color += mix(uPrimaryColor, vec3(1.0, 0.95, 0.82), rnd.x * 0.5) * spark * 0.85;
        alpha += spark * 0.72;
    }

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.035;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`;
