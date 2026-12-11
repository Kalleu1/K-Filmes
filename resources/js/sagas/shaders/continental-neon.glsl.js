import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    vec3 color = vec3(0.0);
    float alpha = 0.0;

    // Lasers volumétricos cruzando a boate Red Circle
    float beamCount = uIsMobile > 0.5 ? 2.0 : 4.0;
    for (float i = 0.0; i < 4.0; i += 1.0) {
        if (i >= beamCount) break;
        float dirSign = mod(i, 2.0) < 0.5 ? 1.0 : -1.0;
        float ang = dirSign * (0.42 + 0.18 * sin(uTime * (0.38 + i * 0.11) + i * 1.7));
        vec2 anchor = vec2(mix(-0.45, 0.45, i / 3.0), 0.52) + (ptr * 0.14);
        vec2 normal = vec2(cos(ang), sin(ang));

        float lineDist = abs(dot(p - anchor, normal));
        float core = exp(-lineDist * 48.0);
        float halo = exp(-lineDist * 8.5) * 0.28;
        float intensity = (core + halo) * (0.48 + uAudioEnergy * 0.42);

        vec3 beamCol = mod(i, 2.0) < 0.5 ? uPrimaryColor : uSecondaryColor;
        color += beamCol * intensity;
        alpha += intensity * 0.62;
    }

    // Facetas geométricas prismáticas (Sala de Espelhos) iluminadas pela passagem dos feixes
    float facetA = abs(fract((p.x * 0.866 + p.y * 0.5) * 2.4) - 0.5);
    float facetB = abs(fract((p.x * 0.866 - p.y * 0.5) * 2.4) - 0.5);
    float mirrorEdges = smoothstep(0.03, 0.004, min(facetA, facetB));
    float ptrField = exp(-length(p - ptr) * 2.2);
    float mirrorGlow = mirrorEdges * (0.08 + ptrField * 0.34 + uAudioEnergy * 0.18);

    color += mix(uSecondaryColor, uPrimaryColor, 0.5) * mirrorGlow;
    alpha += mirrorGlow * 0.55;

    // Retícula tática circular minimalista seguindo o ponteiro
    float dPtr = length(p - ptr);
    float reticleRing = exp(-abs(dPtr - 0.068) * 95.0);
    float crosshair = (exp(-abs(p.x - ptr.x) * 140.0) + exp(-abs(p.y - ptr.y) * 140.0))
        * step(0.032, dPtr) * step(dPtr, 0.088);
    float reticleStrength = mix(0.24, 0.85, uPointerActive) + uAudioEnergy * 0.2;

    color += mix(uPrimaryColor, vec3(1.0), 0.45) * (reticleRing + crosshair) * reticleStrength;
    alpha += (reticleRing + crosshair) * reticleStrength * 0.72;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.025;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
