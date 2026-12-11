import { COMMON_GLSL } from './common.glsl';

export default COMMON_GLSL + `
float causticLayer(vec2 uv, float t) {
    vec2 i = floor(uv);
    vec2 f = fract(uv);
    float minDist = 1.0;

    for (int y = 0; y <= 1; y++) {
        for (int x = 0; x <= 1; x++) {
            vec2 neighbor = vec2(float(x), float(y)) - 0.5;
            vec2 rnd = hash22(i + neighbor);
            vec2 pt = neighbor + 0.5 + 0.36 * sin(t + 6.2831 * rnd);
            minDist = min(minDist, length(pt - f));
        }
    }

    return pow(clamp(1.0 - minDist * 1.15, 0.0, 1.0), 3.2);
}

void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 p = (vUv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Cáusticas oceânicas em verde-esmeralda/turquesa
    float t = uTime * 0.85;
    float waveWarp = sin(p.y * 4.5 + t) * 0.04;
    float c1 = causticLayer(p * 4.2 + vec2(t * 0.14 + waveWarp, -t * 0.1), t);
    float c2 = uIsMobile > 0.5 ? c1 : causticLayer(p * 6.4 - vec2(t * 0.11, t * 0.13), t * 1.15);
    float caustics = mix(c1, (c1 + c2) * 0.62, 0.65);

    // Bússola SDF no centro apontando para o ponteiro (o que você mais deseja)
    float radius = length(p);
    float angle = atan(p.y, p.x);
    float ringOuter = exp(-abs(radius - 0.27) * 85.0);
    float ringInner = exp(-abs(radius - 0.225) * 110.0) * 0.65;
    float ticks = pow(abs(cos(angle * 8.0)), 22.0) * exp(-abs(radius - 0.248) * 52.0);

    vec2 dir = length(ptr) > 0.01 ? normalize(ptr) : vec2(0.0, 1.0);
    vec2 ortho = vec2(-dir.y, dir.x);
    float along = dot(p, dir);
    float perp = abs(dot(p, ortho));

    float needleLen = 0.21;
    float needleWidth = mix(0.022, 0.002, clamp(abs(along) / needleLen, 0.0, 1.0));
    float needle = smoothstep(needleWidth, needleWidth * 0.2, perp) * step(abs(along), needleLen);
    float northHalf = needle * step(0.0, along);
    float southHalf = needle * step(along, 0.0) * 0.45;

    float ptrGlow = exp(-length(p - ptr) * 2.8) * (mix(0.32, 0.85, uPointerActive) + uAudioEnergy * 0.25);
    float compassStrength = 0.36 + uPointerActive * 0.32 + uAudioEnergy * 0.2;

    vec3 color = uSecondaryColor * caustics * (0.42 + ptrGlow * 0.55)
        + uPrimaryColor * (ringOuter + ringInner + ticks) * compassStrength
        + mix(uPrimaryColor, vec3(1.0, 0.96, 0.82), 0.55) * (northHalf + southHalf) * (compassStrength + 0.15);

    float alpha = caustics * 0.36
        + (ringOuter + ringInner + ticks) * compassStrength * 0.72
        + (northHalf + southHalf) * 0.68;

    color += (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.028;
    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.9));
}
`;
