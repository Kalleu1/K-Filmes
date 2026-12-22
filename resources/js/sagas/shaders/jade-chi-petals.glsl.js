import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float t = uTime * 0.24;

    // Correntes místicas de Chi dourado e jade no Vale da Paz
    float flow1 = fbm(p * 2.4 + vec2(-t * 1.1, t * 0.55));
    float flow2 = fbm(p * 3.9 + vec2(t * 0.75, -t * 0.4) + flow1 * 0.65);
    float chiMist = smoothstep(0.32, 0.84, flow1 * 0.55 + flow2 * 0.5);

    vec3 color = mix(uSecondaryColor * 0.62, uPrimaryColor, flow2) * chiMist * (0.34 + uAudioEnergy * 0.25);
    float alpha = chiMist * 0.34;

    // Pétalas de pessegueiro sagrado levadas pela brisa noturna
    vec3 peachPetalCol = vec3(1.0, 0.72, 0.82);
    float petalLayers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= petalLayers) break;
        float scale = 5.4 + l * 3.2;
        vec2 wind = vec2(uTime * (0.28 + l * 0.11), uTime * (0.14 + l * 0.05));
        vec2 gridUv = p * scale + wind + vec2(l * 7.3, sin(p.x * 2.0 + uTime * 0.6) * 0.25);
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 31.7);

        if (rnd.x > 0.46) {
            vec2 offset = (rnd - 0.5) * 0.48;
            vec2 q = f - offset;
            float ang = uTime * (1.2 + rnd.y * 1.8) + rnd.x * 6.2831;
            float ca = cos(ang);
            float sa = sin(ang);
            vec2 rq = vec2(ca * q.x - sa * q.y, sa * q.x + ca * q.y);

            // Silhueta ovalada suave de pétala
            vec2 petalSpace = vec2(rq.x * 1.85, rq.y * 0.95);
            float d = length(petalSpace);
            float petal = smoothstep(0.095, 0.025, d);

            vec3 pCol = mix(peachPetalCol, uPrimaryColor, rnd.y * 0.42);
            color += pCol * petal * (0.78 + uAudioEnergy * 0.28);
            alpha += petal * 0.64;
        }
    }

    // Ondas concêntricas de Chi do Dragão Guerreiro no ponteiro
    vec2 dp = p - ptr;
    float dPtr = length(dp);
    float swirlAngle = dPtr > 0.001 ? atan(dp.y, dp.x) : 0.0;
    float yinWave = 0.5 + 0.5 * sin(swirlAngle * 2.0 - uTime * 2.6 + dPtr * 18.0);
    float chiStrength = mix(0.36, 0.96, uPointerActive) + uAudioEnergy * 0.35;
    float chiHalo = exp(-dPtr * 5.6) * chiStrength;
    float chiRing = exp(-abs(dPtr - (0.095 + 0.015 * sin(uTime * 3.0))) * 34.0) * yinWave * chiStrength;

    color += mix(uSecondaryColor, uPrimaryColor, yinWave) * (chiHalo * 0.68 + chiRing * 0.85);
    alpha += chiHalo * 0.55 + chiRing * 0.6;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.025;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
