import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Cadência ritmada de passos pesados do T-Rex fazendo a água vibrar (BUM... pausa... BUM...)
    vec2 origin = vec2(0.0, -0.06);
    float dCenter = length(p - origin);

    float cycleA = mod(uTime, 2.4);
    float waveFrontA = cycleA * 0.48;
    float ringA = sin((dCenter - waveFrontA) * 34.0)
        * exp(-abs(dCenter - waveFrontA) * 7.2)
        * exp(-cycleA * 1.05);

    float cycleB = mod(uTime + 1.2, 2.4);
    float waveFrontB = cycleB * 0.44;
    float ringB = sin((dCenter - waveFrontB) * 30.0)
        * exp(-abs(dCenter - waveFrontB) * 8.4)
        * exp(-cycleB * 1.25) * 0.55;

    // Ondas interativas geradas pelo toque / cursor interferindo na superfície
    float dPtr = length(p - ptr);
    float ptrWave = sin((dPtr - uTime * 0.34) * 32.0)
        * exp(-dPtr * 3.6)
        * (mix(0.18, 0.72, uPointerActive) + uAudioEnergy * 0.3);

    float combined = ringA + ringB + ptrWave;
    float crest = max(0.0, combined);
    float trough = max(0.0, -combined);

    // Pulso elétrico atmosférico muito sutil na borda superior
    float fenceTick = pow(max(0.0, sin(uTime * 0.85)), 24.0);
    float topHorizon = exp(-abs(vUv.y - 0.92) * 18.0) * fenceTick * 0.35;

    vec3 waterBase = uSecondaryColor * 0.14 * (1.0 - smoothstep(0.0, 0.85, dCenter));
    vec3 color = waterBase
        + mix(uSecondaryColor, uPrimaryColor, 0.72) * crest * (0.95 + uAudioEnergy * 0.35)
        + uSecondaryColor * trough * 0.42
        + uPrimaryColor * topHorizon;

    float alpha = crest * 0.78 + trough * 0.28 + topHorizon * 0.45 + 0.06;
    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.025;

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
