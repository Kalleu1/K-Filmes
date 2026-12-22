import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    vec3 color = vec3(0.0);
    float alpha = 0.0;

    // Ponto de fuga da corrida noturna acompanhando levemente o ponteiro
    vec2 vanish = mix(vec2(0.0, -0.04), ptr * 0.45, uPointerActive);
    vec2 rel = p - vanish;
    float dist = length(rel);
    float angle = dist > 0.001 ? atan(rel.y, rel.x) : 0.0;

    // Feixes radiais de velocidade (chama azul de Nitro NOS + lanternas laranja/âmbar)
    float speed = uTime * (2.6 + uAudioEnergy * 1.8);
    float lanes = uIsMobile > 0.5 ? 22.0 : 34.0;
    float sector = floor((angle + 3.14159) / 6.28318 * lanes);
    float sectorSeed = hash12(vec2(sector, 9.7));

    float localAngle = fract((angle + 3.14159) / 6.28318 * lanes) - 0.5;
    float beamMask = exp(-abs(localAngle) * 14.0);
    float streakWave = fract(dist * (1.8 + sectorSeed * 1.6) - speed * (0.45 + sectorSeed * 0.75) + sectorSeed * 5.0);
    float streak = smoothstep(0.0, 0.25, streakWave) * smoothstep(0.88, 0.3, streakWave);
    float radialFade = smoothstep(0.08, 0.38, dist) * smoothstep(1.25, 0.45, dist);

    float intensity = beamMask * streak * radialFade * step(0.28, sectorSeed) * (0.72 + uAudioEnergy * 0.48);
    vec3 streakCol = mix(uPrimaryColor, uSecondaryColor, step(0.62, sectorSeed));
    color += streakCol * intensity * 0.95;
    alpha += intensity * 0.68;

    // Brilho de asfalto molhado na base do banner
    float roadGlow = smoothstep(0.05, -0.48, p.y) * (0.24 + 0.16 * fbm(vec2(p.x * 4.5, p.y * 8.0 - uTime * 2.2)));
    color += mix(uPrimaryColor, uSecondaryColor, 0.38) * roadGlow * 0.75;
    alpha += roadGlow * 0.48;

    // Chama de purga de Nitro (NOS) no ponteiro
    float dPtr = length(p - ptr);
    float nosPulse = 0.86 + 0.14 * sin(uTime * 14.0);
    float nosStrength = (mix(0.34, 0.98, uPointerActive) + uAudioEnergy * 0.38) * nosPulse;
    float nosCore = exp(-dPtr * 7.8) * nosStrength;
    float nosShock = exp(-abs(dPtr - (0.09 + uAudioEnergy * 0.035)) * 42.0) * nosStrength * 0.55;

    color += mix(uPrimaryColor, vec3(0.86, 0.97, 1.0), 0.5) * nosCore * 0.9 + uSecondaryColor * nosShock;
    alpha += nosCore * 0.65 + nosShock * 0.48;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.025;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
