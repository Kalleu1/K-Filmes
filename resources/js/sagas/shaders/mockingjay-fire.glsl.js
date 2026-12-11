import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
float hexEdgeDist(vec2 p) {
    p = abs(p);
    return max(dot(p, vec2(0.5, 0.8660254)), p.x);
}

vec2 hexCell(vec2 p) {
    vec2 r = vec2(1.0, 1.7320508);
    vec2 h = r * 0.5;
    vec2 a = mod(p, r) - h;
    vec2 b = mod(p - h, r) - h;
    return dot(a, a) < dot(b, b) ? a : b;
}

void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Distorção local da cúpula hexagonal perto do ponteiro
    float distPtr = length(p - ptr);
    float ptrForce = exp(-distPtr * 2.8) * (mix(0.38, 1.0, uPointerActive) + uAudioEnergy * 0.35);
    vec2 domeUv = p * mix(8.5, 6.2, uIsMobile) + normalize(p - ptr + vec2(0.0001)) * ptrForce * 0.16;

    vec2 hc = hexCell(domeUv);
    float edge = hexEdgeDist(hc);
    float hexLine = smoothstep(0.45, 0.495, edge);

    // Explosão única de abertura sincronizada com as asas do Tordo (0s -> 3.4s)
    float introBurst = exp(-pow((uTime - 1.1) * 1.25, 2.0));
    float expandR = clamp(uTime * 0.42, 0.0, 1.45);
    float fireRing = exp(-abs(length(p) - expandR) * 12.0) * smoothstep(3.6, 2.6, uTime);
    float introFlash = introBurst * 0.72 + fireRing * 1.15;

    // Arco de chamas contornando a base da arena
    float baseArc = smoothstep(0.48, 0.0, vUv.y) * smoothstep(0.28, 0.82, fbm(vec2(p.x * 3.0, p.y * 2.4 - uTime * 0.9)));
    float hexGlow = hexLine * (0.14 + ptrForce * 0.62 + introFlash * 0.95 + uAudioEnergy * 0.25);

    vec3 domeColor = mix(uPrimaryColor, uSecondaryColor, ptrForce * 0.45 + fireRing * 0.65);
    vec3 flameColor = mix(uSecondaryColor, vec3(1.0, 0.92, 0.72), fireRing * 0.65 + baseArc * 0.35);

    vec3 color = domeColor * hexGlow
        + flameColor * baseArc * (0.45 + introBurst * 0.65)
        + mix(uSecondaryColor, uPrimaryColor, 0.6) * fireRing * 0.75;

    float alpha = hexGlow * 0.75 + baseArc * 0.34 + fireRing * 0.58;
    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.03;

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`;
