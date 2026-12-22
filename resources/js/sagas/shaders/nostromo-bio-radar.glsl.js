import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Névoa criogênica biomecânica em LV-426
    float t = uTime * 0.16;
    float bio1 = fbm(p * 2.5 + vec2(t * 0.6, -t * 0.35));
    float bio2 = fbm(p * 4.8 - vec2(t * 0.4, t * 0.5) + bio1 * 0.7);
    float mist = smoothstep(0.34, 0.86, bio1 * 0.55 + bio2 * 0.48);

    vec3 color = mix(uSecondaryColor * 0.45, uPrimaryColor * 0.55, bio2) * mist * 0.42;
    float alpha = mist * 0.34;

    // Rastreador de movimento M314 centrado no ponteiro (ou varredura autônoma)
    vec2 dp = p - ptr;
    float d = length(dp);
    float rings = exp(-abs(fract(d * 7.5) - 0.5) * 28.0) * smoothstep(0.58, 0.05, d) * 0.28;

    float sweepSpeed = uTime * 2.1;
    vec2 sweepDir = vec2(cos(sweepSpeed), sin(sweepSpeed));
    vec2 normDp = d > 0.001 ? dp / d : vec2(1.0, 0.0);
    float sweepDot = dot(normDp, sweepDir);
    float sweepCross = dp.x * sweepDir.y - dp.y * sweepDir.x;
    float trailingArc = smoothstep(0.45, 0.998, sweepDot) * step(0.0, sweepCross) * smoothstep(0.55, 0.02, d);

    // Sinal de contato hostil pulsando próximo ao feixe
    vec2 blipPos = ptr + vec2(cos(uTime * 0.55) * 0.14, sin(uTime * 0.72) * 0.11);
    float dBlip = length(p - blipPos);
    float blipPing = pow(0.5 + 0.5 * sin(uTime * 5.2), 3.0);
    float blipCore = smoothstep(0.032, 0.005, dBlip) * (0.55 + blipPing * 0.75);
    float blipWave = exp(-abs(dBlip - fract(uTime * 0.82) * 0.16) * 52.0) * (1.0 - fract(uTime * 0.82)) * 0.65;

    float trackerGain = mix(0.48, 1.0, uPointerActive) + uAudioEnergy * 0.35;
    color += uPrimaryColor * (rings + trailingArc * 0.62) * trackerGain;
    color += mix(uPrimaryColor, vec3(0.92, 1.0, 0.88), 0.55) * (blipCore + blipWave) * trackerGain;
    alpha += (rings * 0.7 + trailingArc * 0.48 + blipCore * 0.8 + blipWave * 0.55) * trackerGain;

    // Scanlines sutis de terminal CRT MU/TH/UR 6000
    float scanline = 0.94 + 0.06 * sin(vUv.y * uResolution.y * 0.65);
    color *= scanline;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.028;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
