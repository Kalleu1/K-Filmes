import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float cols = mix(52.0, 28.0, uIsMobile);
    float rows = cols * 0.62;
    vec2 grid = vec2(vUv.x * cols, vUv.y * rows);

    float colId = floor(grid.x);
    float colSeed = hash12(vec2(colId, 4.3));
    float colSpeed = 1.35 + colSeed * 2.15 + uAudioEnergy * 0.45;
    float dropOffset = uTime * colSpeed + colSeed * 19.0;

    float cellX = fract(grid.x);
    float cellY = fract(grid.y + dropOffset);
    float rowId = floor(grid.y + dropOffset);

    // Cauda digital descendente na coluna
    float trailPos = fract(vUv.y * 1.15 + uTime * (0.28 + colSeed * 0.32) + colSeed * 5.0);
    float trail = pow(1.0 - trailPos, 4.2) * step(0.18, colSeed);
    float head = smoothstep(0.055, 0.0, trailPos) * step(0.25, colSeed);

    // Variação de glifos discretos por célula
    float glyphTick = floor(uTime * (4.0 + colSeed * 5.0));
    float glyphNoise = hash12(vec2(colId * 3.1, rowId * 1.7 + glyphTick));
    float glyphMask = smoothstep(0.18, 0.35, cellX) * smoothstep(0.82, 0.65, cellX)
        * smoothstep(0.16, 0.34, cellY) * smoothstep(0.84, 0.66, cellY)
        * step(0.28, glyphNoise);

    float ptrGlow = exp(-length(p - ptr) * 2.8) * mix(0.25, 0.72, uPointerActive);
    float scanline = 0.92 + 0.08 * sin(gl_FragCoord.y * 1.4);

    vec3 trailCol = mix(uSecondaryColor, uPrimaryColor, 0.65) * glyphMask * trail * (0.65 + ptrGlow);
    vec3 headCol = mix(uPrimaryColor, vec3(0.88, 1.0, 0.93), 0.72) * glyphMask * head * 1.15;

    vec3 color = (trailCol + headCol) * scanline;
    float alpha = clamp((trail * 0.52 + head * 0.85) * glyphMask + ptrGlow * 0.08, 0.0, 0.88);

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.028;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
