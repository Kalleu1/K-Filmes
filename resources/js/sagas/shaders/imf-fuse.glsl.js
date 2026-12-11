import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    vec3 color = vec3(0.0);
    float alpha = 0.0;

    // Grade ortogonal de sensores do cofre da CIA (horizontal e vertical)
    float gridCount = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float i = 0.0; i < 3.0; i += 1.0) {
        if (i >= gridCount) break;
        float posH = -0.26 + i * 0.26 + 0.03 * sin(uTime * 0.7 + i * 1.9);
        float posV = -0.45 + i * 0.45 + 0.04 * cos(uTime * 0.55 + i * 2.1);

        float beamH = exp(-abs(p.y - posH) * 95.0) + exp(-abs(p.y - posH) * 16.0) * 0.16;
        float beamV = exp(-abs(p.x - posV) * 95.0) + exp(-abs(p.x - posV) * 16.0) * 0.16;

        float sensor = (beamH + beamV) * (0.28 + uAudioEnergy * 0.25);
        color += mix(uSecondaryColor, uPrimaryColor, 0.35) * sensor;
        alpha += sensor * 0.52;
    }

    // Feixe horizontal de varredura periódica
    float scanY = 0.45 - mod(uTime * 0.28, 0.95);
    float scanBar = exp(-abs(p.y - scanY) * 32.0) * 0.45;
    color += uSecondaryColor * scanBar;
    alpha += scanBar * 0.45;

    // Cronômetro segmentado de 12 arcos seguindo o ponteiro
    vec2 dp = p - ptr;
    float dPtr = length(dp);
    float ang = dPtr > 0.001 ? atan(dp.y, dp.x) : 0.0;
    float segments = step(0.15, sin(ang * 12.0 - uTime * 2.4));
    float ringOuter = exp(-abs(dPtr - 0.105) * 85.0) * segments;
    float ringInner = exp(-abs(dPtr - 0.078) * 105.0) * 0.55;
    float timerStrength = mix(0.32, 0.95, uPointerActive) + uAudioEnergy * 0.3;

    color += uPrimaryColor * (ringOuter + ringInner) * timerStrength;
    alpha += (ringOuter + ringInner) * timerStrength * 0.72;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.025;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
