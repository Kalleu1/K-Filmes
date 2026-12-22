import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Neblina rasteira de mansão mal-assombrada (mais densa rente ao chão do banner)
    float t = uTime * 0.22;
    float fog1 = fbm(vec2(p.x * 2.3 + t * 0.85, p.y * 3.4 - t * 0.18));
    float fog2 = fbm(vec2(p.x * 4.1 - t * 0.55, p.y * 4.6 + fog1 * 0.7));
    float groundMask = smoothstep(0.32, -0.46, p.y);
    float hauntedMist = smoothstep(0.24, 0.82, fog1 * 0.56 + fog2 * 0.48) * (0.34 + groundMask * 0.78);

    vec3 mistTint = mix(uSecondaryColor * 0.78, uPrimaryColor * 0.85, smoothstep(0.25, 0.8, fog2));
    vec3 color = mistTint * hauntedMist * (0.48 + uAudioEnergy * 0.28);
    float alpha = hauntedMist * 0.48;

    // Vagalumes / orbes ectoplasmáticos flutuando na noite
    float orbLayers = uIsMobile > 0.5 ? 1.0 : 2.0;
    for (float l = 0.0; l < 2.0; l += 1.0) {
        if (l >= orbLayers) break;
        float scale = 5.2 + l * 3.4;
        vec2 gridUv = p * scale + vec2(uTime * (0.14 + l * 0.08), -sin(uTime * 0.4 + l) * 0.22);
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 29.1);

        if (rnd.y > 0.56) {
            vec2 offset = (rnd - 0.5) * 0.52;
            offset.y += sin(uTime * 1.6 + rnd.x * 6.28) * 0.08;
            float d = length(f - offset);
            float pulse = 0.45 + 0.55 * sin(uTime * (2.0 + rnd.x * 2.0) + rnd.y * 9.0);
            float orb = smoothstep(0.11, 0.012, d) * pulse;

            color += mix(uPrimaryColor, uSecondaryColor, step(0.55, rnd.x)) * orb * 0.72;
            alpha += orb * 0.54;
        }
    }

    // Feixe de lanterna de detetive da Mistério S.A. seguindo o ponteiro
    float dPtr = length(p - ptr);
    float beamStrength = mix(0.36, 0.98, uPointerActive) + uAudioEnergy * 0.26;
    float lanternCore = exp(-dPtr * 5.8) * beamStrength;
    float lanternHalo = exp(-dPtr * 2.4) * beamStrength * 0.34;
    vec3 lanternCol = mix(uPrimaryColor, vec3(1.0, 0.95, 0.76), 0.58);

    color += lanternCol * lanternCore * 0.76 + uSecondaryColor * lanternHalo;
    alpha += lanternCore * 0.56 + lanternHalo * 0.36;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.025;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
