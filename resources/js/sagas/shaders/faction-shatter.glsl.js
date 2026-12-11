import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
float voronoiEdge(vec2 uv) {
    vec2 i = floor(uv);
    vec2 f = fract(uv);
    float d1 = 8.0;
    float d2 = 8.0;

    for (int y = -1; y <= 1; y++) {
        for (int x = -1; x <= 1; x++) {
            vec2 neighbor = vec2(float(x), float(y));
            vec2 rnd = hash22(i + neighbor);
            vec2 pt = neighbor + 0.5 + 0.38 * sin(uTime * 0.18 + 6.2831 * rnd);
            vec2 diff = pt - f;
            float distSq = dot(diff, diff);

            if (distSq < d1) {
                d2 = d1;
                d1 = distSq;
            } else if (distSq < d2) {
                d2 = distSq;
            }
        }
    }

    return sqrt(d2) - sqrt(d1);
}

void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Vidro estilhaçado com leve paralaxe do ponteiro
    vec2 shatterUv = (p - ptr * 0.08) * mix(4.8, 3.6, uIsMobile);
    float edge = voronoiEdge(shatterUv);
    float cracks = smoothstep(0.055, 0.008, edge);

    float dPtr = length(p - ptr);
    float ptrPulse = exp(-dPtr * 2.5) * (mix(0.32, 0.95, uPointerActive) + uAudioEnergy * 0.3);

    // Anel minimalista das 5 facções no centro
    float radius = max(length(p), 0.001);
    float angle = length(p) > 0.001 ? atan(p.y, p.x) : 0.0;
    float sectorGaps = smoothstep(0.0, 0.25, abs(sin((angle + uTime * 0.12) * 2.5)));
    float factionRing = exp(-abs(radius - 0.23) * 65.0) * sectorGaps * (0.28 + uAudioEnergy * 0.35);

    vec3 crackCol = mix(uSecondaryColor, uPrimaryColor, ptrPulse * 0.85);
    vec3 color = crackCol * cracks * (0.22 + ptrPulse * 0.88)
        + mix(uPrimaryColor, uSecondaryColor, 0.4) * factionRing;

    float alpha = cracks * (0.24 + ptrPulse * 0.58) + factionRing * 0.55;
    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.028;

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
