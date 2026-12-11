const VERTEX_SHADER = `
attribute vec2 aPosition;
varying vec2 vUv;

void main() {
    vUv = aPosition * 0.5 + 0.5;
    gl_Position = vec4(aPosition, 0.0, 1.0);
}
`;

const COMMON_GLSL = `
#ifdef GL_FRAGMENT_PRECISION_HIGH
precision highp float;
#else
precision mediump float;
#endif

varying vec2 vUv;

uniform float uTime;
uniform vec2 uResolution;
uniform vec2 uPointer;
uniform float uPointerActive;
uniform float uScrollProgress;
uniform float uAudioEnergy;
uniform vec3 uPrimaryColor;
uniform vec3 uSecondaryColor;
uniform float uIsMobile;

float hash12(vec2 p) {
    vec3 p3 = fract(vec3(p.xyx) * 0.1031);
    p3 += dot(p3, p3.yzx + 33.33);
    return fract((p3.x + p3.y) * p3.z);
}

vec2 hash22(vec2 p) {
    vec3 p3 = fract(vec3(p.xyx) * vec3(0.1031, 0.1030, 0.0973));
    p3 += dot(p3, p3.yzx + 33.33);
    return fract((p3.xx + p3.yz) * p3.zy);
}

float noise(vec2 p) {
    vec2 i = floor(p);
    vec2 f = fract(p);
    vec2 u = f * f * (3.0 - 2.0 * f);
    float a = hash12(i);
    float b = hash12(i + vec2(1.0, 0.0));
    float c = hash12(i + vec2(0.0, 1.0));
    float d = hash12(i + vec2(1.0, 1.0));
    return mix(mix(a, b, u.x), mix(c, d, u.x), u.y);
}

float fbm(vec2 p) {
    float v = 0.0;
    float a = 0.5;
    mat2 rot = mat2(0.8, 0.6, -0.6, 0.8);
    for (int i = 0; i < 4; i++) {
        v += a * noise(p);
        p = rot * p * 2.02;
        a *= 0.5;
    }
    return v;
}
`;

const FRAGMENT_SHADERS = {
    'lumos-mist': COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 uv = vUv;
    vec2 p = (uv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float t = uTime * 0.22;
    float mist1 = fbm(p * 2.2 + vec2(t, -t * 0.45));
    float mist2 = fbm(p * 3.8 - vec2(t * 0.7, t * 0.35) + mist1 * 0.45);
    float mist = smoothstep(0.28, 0.82, mist1 * 0.6 + mist2 * 0.45);

    // Lumos wand beam following pointer / touch
    float dist = length(p - ptr);
    float wandBoost = mix(0.68, 1.15, uPointerActive) + uAudioEnergy * 0.22;
    float lumosCore = exp(-dist * 5.2) * wandBoost;
    float lumosHalo = exp(-dist * 1.95) * (0.42 + uAudioEnergy * 0.18);

    // Volumetric light rays around wand
    float angle = atan(p.y - ptr.y, p.x - ptr.x);
    float rays = 0.5 + 0.5 * sin(angle * 7.0 + uTime * 0.7) * cos(angle * 4.0 - uTime * 0.45);
    float rayGlow = exp(-dist * 2.5) * rays * 0.24 * wandBoost;

    vec3 color = vec3(0.0);
    float alpha = 0.0;

    // Magical blue-silver mist illuminated near Lumos
    vec3 mistColor = mix(uSecondaryColor * 0.55, uPrimaryColor, smoothstep(0.75, 0.08, dist));
    color += mistColor * mist * (0.22 + lumosHalo * 0.95);
    alpha += mist * 0.24;

    // Warm wand core + golden halo
    vec3 coreWhite = mix(uPrimaryColor, vec3(1.0, 0.97, 0.88), 0.72);
    color += coreWhite * lumosCore * 0.95;
    color += uPrimaryColor * (lumosHalo + rayGlow);
    alpha += lumosCore * 0.7 + lumosHalo * 0.45 + rayGlow * 0.4;

    // Floating golden bokeh sparks
    float sparkLayers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= sparkLayers) break;
        float scale = 7.0 + l * 4.5;
        vec2 gridUv = p * scale + vec2(l * 3.1, -uTime * (0.22 + l * 0.1));
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 19.7);
        vec2 offset = (rnd - 0.5) * 0.65;
        offset.x += sin(uTime * 1.3 + rnd.y * 6.28) * 0.12;
        float d = length(f - offset);
        float twinkle = 0.45 + 0.55 * sin(uTime * (2.2 + rnd.x * 2.5) + rnd.y * 12.0);
        float radius = mix(0.045, 0.085, rnd.x) * (1.0 + uAudioEnergy * 0.35);
        float spark = smoothstep(radius, radius * 0.12, d) * twinkle * step(0.42, rnd.y);
        vec3 sparkCol = mix(uPrimaryColor, vec3(1.0, 0.95, 0.82), rnd.x * 0.5);
        color += sparkCol * spark * 0.85;
        alpha += spark * 0.72;
    }

    // Subtle film grain + scroll fade
    float grain = (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.035;
    color += grain;

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`,

    'spice-wind': COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 uv = vUv;
    vec2 p = (uv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    float t = uTime * 0.36;

    // Heat haze shimmer near lower horizon
    float horizonMask = smoothstep(0.55, 0.0, uv.y);
    float heatWave = sin(uv.y * 38.0 - uTime * 3.4 + fbm(p * 4.0) * 4.0) * 0.012 * horizonMask;

    // Wind-blown sand & desert mist
    vec2 windUv = vec2(p.x * 1.4 - t * 1.15, p.y * 2.6 + sin(p.x * 1.5 - t) * 0.15 + heatWave);
    float sandMist = fbm(windUv);
    float sandBands = smoothstep(0.32, 0.84, sandMist);

    float ptrDist = length(p - ptr);
    float ptrSwirl = exp(-ptrDist * 2.6) * 0.28;

    vec3 color = uPrimaryColor * sandBands * (0.28 + horizonMask * 0.18 + ptrSwirl);
    float alpha = sandBands * (0.26 + horizonMask * 0.14);

    // Blue Spice + golden sand particles swept by wind
    float layers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= layers) break;
        float scale = 9.0 + l * 6.0;
        float speed = 0.9 + l * 0.45;
        vec2 gridUv = p * scale + vec2(-uTime * speed, sin(p.x * 2.0 + l) * 0.35 - uTime * 0.12);
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 31.3);
        vec2 offset = (rnd - 0.5) * 0.62;
        vec2 delta = f - offset;
        delta.x *= 0.65; // wind elongation
        float d = length(delta);

        float shimmer = 0.5 + 0.5 * sin(uTime * 3.8 + rnd.x * 18.0);
        float isSpice = step(0.62, rnd.y); // ~38% glowing blue Spice
        float radius = mix(0.035, 0.08, rnd.x) * (1.0 + uAudioEnergy * 0.3);
        float dotGlow = smoothstep(radius, radius * 0.1, d) * shimmer * step(0.32, rnd.x);

        vec3 pCol = mix(uPrimaryColor * 1.05, uSecondaryColor * 1.35, isSpice);
        color += pCol * dotGlow * (isSpice > 0.5 ? 1.1 : 0.72);
        alpha += dotGlow * (isSpice > 0.5 ? 0.85 : 0.55);
    }

    float grain = (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.035;
    color += grain;

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`,

    'noir-rain': COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 uv = vUv;
    vec2 p = (uv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Sweeping Gotham searchlight + pointer follow
    vec2 lightOrigin = vec2(-0.55 * aspect, -0.58);
    vec2 target = mix(vec2(sin(uTime * 0.35) * 0.35, 0.18), ptr, uPointerActive * 0.75);
    vec2 dirToTarget = normalize(target - lightOrigin);
    vec2 fragDir = p - lightOrigin;
    float proj = max(0.0, dot(fragDir, dirToTarget));
    float perp = length(fragDir - dirToTarget * proj);
    float coneWidth = 0.12 + proj * 0.24;
    float beam = exp(-pow(perp / coneWidth, 2.0)) * smoothstep(0.0, 0.35, proj) * exp(-proj * 0.55);

    // Urban fog
    float fog = fbm(p * 2.5 + vec2(uTime * 0.12, -uTime * 0.04));
    float fogMask = smoothstep(0.25, 0.82, fog);

    // Rare subtle distant lightning pulse
    float cycle = mod(uTime, 8.5);
    float lightning = (exp(-cycle * 10.0) + exp(-abs(cycle - 0.22) * 18.0) * 0.65) * 0.22;

    vec3 color = uPrimaryColor * (beam * (0.36 + uAudioEnergy * 0.18) + fogMask * 0.16);
    color += vec3(0.75, 0.86, 1.0) * lightning * (0.4 + fogMask * 0.6);
    float alpha = beam * 0.42 + fogMask * 0.22 + lightning * 0.35;

    // 3 parallax layers of diagonal Gotham rain
    float rainLayers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= rainLayers) break;
        vec2 slant = vec2(p.x * 1.15 + p.y * 0.22, p.y);
        vec2 scale = vec2(28.0 + l * 14.0, 3.6 + l * 1.4);
        vec2 gridUv = slant * scale + vec2(l * 7.3, uTime * (4.6 + l * 1.9));
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv);

        float rnd = hash12(cell + l * 43.1);
        float dropX = abs(f.x - (0.2 + 0.6 * rnd));
        float streak = smoothstep(0.055, 0.008, dropX) * smoothstep(0.0, 0.35, f.y) * smoothstep(1.0, 0.55, f.y);
        float visibility = step(0.45, hash12(cell.yx + l * 11.0));
        float lit = 0.35 + beam * 1.5 + lightning * 2.2;

        float rainIntensity = streak * visibility * lit * (0.28 - l * 0.05);
        color += mix(uPrimaryColor, vec3(0.82, 0.9, 1.0), 0.55) * rainIntensity;
        alpha += rainIntensity * 0.85;
    }

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`,

    'embers-glow': COMMON_GLSL + `
void main() {
    float aspect = uResolution.x / max(uResolution.y, 1.0);
    vec2 uv = vUv;
    vec2 p = (uv - 0.5) * vec2(aspect, 1.0);
    vec2 ptr = (uPointer - 0.5) * vec2(aspect, 1.0);

    // Warm molten horizon glow from below
    float bottomGlow = exp(-max(0.0, uv.y) * 3.1) * (0.48 + uAudioEnergy * 0.22);
    float smoke = fbm(p * 2.4 + vec2(sin(uTime * 0.15) * 0.4, -uTime * 0.24));
    float smokeBand = smoothstep(0.28, 0.85, smoke);

    // Subtle golden ring / aura near pointer
    float ptrDist = length(p - ptr);
    float ringAura = exp(-abs(ptrDist - 0.18) * 14.0) * 0.22 * mix(0.4, 1.0, uPointerActive);

    vec3 color = mix(uSecondaryColor, uPrimaryColor, 0.55) * bottomGlow * (0.55 + smokeBand * 0.65);
    color += uPrimaryColor * ringAura;
    float alpha = bottomGlow * 0.48 + smokeBand * 0.14 + ringAura * 0.4;

    // Rising curling embers
    float layers = uIsMobile > 0.5 ? 2.0 : 3.0;
    for (float l = 0.0; l < 3.0; l += 1.0) {
        if (l >= layers) break;
        float scale = 7.5 + l * 4.5;
        float rise = uTime * (0.45 + l * 0.22);
        vec2 curl = vec2(sin(p.y * 4.5 + uTime * 1.4 + l) * 0.28, 0.0);
        vec2 gridUv = (p + curl * 0.14) * scale + vec2(l * 5.7, -rise);
        vec2 cell = floor(gridUv);
        vec2 f = fract(gridUv) - 0.5;
        vec2 rnd = hash22(cell + l * 27.9);
        vec2 offset = (rnd - 0.5) * 0.64;

        float d = length(f - offset);
        float flicker = 0.5 + 0.5 * sin(uTime * (3.5 + rnd.x * 4.0) + rnd.y * 12.0);
        float radius = mix(0.04, 0.09, rnd.x) * (1.0 + uAudioEnergy * 0.3);
        float ember = smoothstep(radius, radius * 0.08, d) * flicker * step(0.36, rnd.y);

        vec3 emberCol = mix(uSecondaryColor * 1.25, vec3(1.0, 0.9, 0.55), rnd.x);
        color += emberCol * ember * 1.05;
        alpha += ember * 0.85;
    }

    float grain = (hash12(gl_FragCoord.xy + fract(uTime) * 100.0) - 0.5) * 0.035;
    color += grain;

    float scrollFade = 1.0 - smoothstep(0.15, 0.95, uScrollProgress);
    gl_FragColor = vec4(color, clamp(alpha * scrollFade, 0.0, 0.92));
}
`,
};

function parseRgbUniform(rgbString, fallback = [234, 184, 72]) {
    const parts = String(rgbString || '')
        .split(',')
        .map(v => parseFloat(v.trim()))
        .filter(n => !Number.isNaN(n));

    if (parts.length < 3) {
        return fallback.map(v => v / 255);
    }

    return [parts[0] / 255, parts[1] / 255, parts[2] / 255];
}

export default class SagaWebGLStage {
    constructor(canvas, options = {}) {
        this.canvas = canvas;
        this.shaderName = options.shader || 'lumos-mist';
        this.primaryColor = parseRgbUniform(options.primaryRgb, [234, 184, 72]);
        this.secondaryColor = parseRgbUniform(options.secondaryRgb, [124, 168, 224]);
        this.onStatusChange = typeof options.onStatusChange === 'function' ? options.onStatusChange : null;

        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.isMobile = window.matchMedia('(max-width: 767px)').matches;

        this.gl = null;
        this.program = null;
        this.uniforms = {};
        this.rafId = null;
        this.isVisible = true;
        this.isEnabled = true;
        this.startTime = performance.now();
        this.elapsed = 0;

        this.targetPointer = { x: 0.5, y: 0.42 };
        this.pointer = { x: 0.5, y: 0.42 };
        this.pointerActive = 0;
        this.targetPointerActive = 0;
        this.scrollProgress = 0;
        this.audioEnergy = 0;

        this.init();
    }

    init() {
        if (!this.canvas) return;

        const gl = this.canvas.getContext('webgl', {
            alpha: true,
            antialias: false,
            depth: false,
            stencil: false,
            powerPreference: 'low-power',
        });

        if (!gl) {
            this.reportStatus('fallback-no-webgl');
            return;
        }

        this.gl = gl;
        const fragmentSource = FRAGMENT_SHADERS[this.shaderName] || FRAGMENT_SHADERS['lumos-mist'];

        const vs = this.compileShader(gl.VERTEX_SHADER, VERTEX_SHADER);
        const fs = this.compileShader(gl.FRAGMENT_SHADER, fragmentSource);
        if (!vs || !fs) {
            this.reportStatus('shader-compile-error');
            return;
        }

        const program = gl.createProgram();
        gl.attachShader(program, vs);
        gl.attachShader(program, fs);
        gl.linkProgram(program);

        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
            console.warn('SagaWebGLStage link error:', gl.getProgramInfoLog(program));
            this.reportStatus('shader-link-error');
            return;
        }

        this.program = program;
        gl.useProgram(program);

        const buffer = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
        gl.bufferData(
            gl.ARRAY_BUFFER,
            new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]),
            gl.STATIC_DRAW
        );

        const posLoc = gl.getAttribLocation(program, 'aPosition');
        gl.enableVertexAttribArray(posLoc);
        gl.vertexAttribPointer(posLoc, 2, gl.FLOAT, false, 0, 0);

        this.uniforms = {
            uTime: gl.getUniformLocation(program, 'uTime'),
            uResolution: gl.getUniformLocation(program, 'uResolution'),
            uPointer: gl.getUniformLocation(program, 'uPointer'),
            uPointerActive: gl.getUniformLocation(program, 'uPointerActive'),
            uScrollProgress: gl.getUniformLocation(program, 'uScrollProgress'),
            uAudioEnergy: gl.getUniformLocation(program, 'uAudioEnergy'),
            uPrimaryColor: gl.getUniformLocation(program, 'uPrimaryColor'),
            uSecondaryColor: gl.getUniformLocation(program, 'uSecondaryColor'),
            uIsMobile: gl.getUniformLocation(program, 'uIsMobile'),
        };

        gl.enable(gl.BLEND);
        gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);

        this.resize();
        this.bindEvents();

        if (this.reducedMotion) {
            this.renderFrame(2.5);
            this.reportStatus('static-reduced-motion');
        } else {
            this.start();
            this.reportStatus('active');
        }
    }

    compileShader(type, source) {
        const gl = this.gl;
        const shader = gl.createShader(type);
        gl.shaderSource(shader, source);
        gl.compileShader(shader);

        if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
            console.warn('SagaWebGLStage compile error:', gl.getShaderInfoLog(shader));
            gl.deleteShader(shader);
            return null;
        }

        return shader;
    }

    reportStatus(status) {
        if (this.onStatusChange) {
            this.onStatusChange(status);
        }
    }

    resize() {
        if (!this.gl || !this.canvas) return;

        this.isMobile = window.matchMedia('(max-width: 767px)').matches;
        const dprCap = this.isMobile ? 1.15 : 1.5;
        const dpr = Math.min(window.devicePixelRatio || 1, dprCap);

        const rect = this.canvas.getBoundingClientRect();
        const width = Math.max(1, Math.floor(rect.width * dpr));
        const height = Math.max(1, Math.floor(rect.height * dpr));

        if (this.canvas.width !== width || this.canvas.height !== height) {
            this.canvas.width = width;
            this.canvas.height = height;
        }

        this.gl.viewport(0, 0, width, height);
    }

    bindEvents() {
        this._onResize = () => {
            this.resize();
            if (this.reducedMotion) {
                this.renderFrame(2.5);
            }
        };

        this._onVisibility = () => {
            if (document.hidden) {
                this.pause();
            } else if (this.isVisible && this.isEnabled && !this.reducedMotion) {
                this.start();
            }
        };

        const host = this.canvas.parentElement || this.canvas;
        this._onPointerMove = (e) => {
            const rect = host.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;

            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;

            this.targetPointer.x = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
            this.targetPointer.y = Math.max(0, Math.min(1, 1 - (clientY - rect.top) / rect.height));
            this.targetPointerActive = 1;
        };

        this._onPointerLeave = () => {
            this.targetPointerActive = 0;
        };

        window.addEventListener('resize', this._onResize, { passive: true });
        document.addEventListener('visibilitychange', this._onVisibility);

        host.addEventListener('pointermove', this._onPointerMove, { passive: true });
        host.addEventListener('pointerdown', this._onPointerMove, { passive: true });
        host.addEventListener('pointerleave', this._onPointerLeave, { passive: true });

        if ('IntersectionObserver' in window) {
            this._observer = new IntersectionObserver((entries) => {
                const entry = entries[0];
                this.isVisible = Boolean(entry && entry.isIntersecting);
                if (this.isVisible && this.isEnabled && !this.reducedMotion && !document.hidden) {
                    this.start();
                } else {
                    this.pause();
                }
            }, { threshold: 0.05 });

            this._observer.observe(this.canvas);
        }
    }

    setEnabled(enabled) {
        this.isEnabled = Boolean(enabled);
        this.canvas.style.opacity = this.isEnabled ? '1' : '0';

        if (!this.isEnabled) {
            this.pause();
            this.reportStatus('paused-by-user');
            return;
        }

        if (this.reducedMotion) {
            this.renderFrame(2.5);
            this.reportStatus('static-reduced-motion');
        } else if (this.isVisible && !document.hidden) {
            this.start();
            this.reportStatus('active');
        }
    }

    setScrollProgress(progress) {
        this.scrollProgress = Math.max(0, Math.min(1, Number(progress) || 0));
    }

    setAudioEnergy(energy) {
        this.audioEnergy = Math.max(0, Math.min(1, Number(energy) || 0));
    }

    start() {
        if (!this.gl || !this.program || this.rafId !== null || this.reducedMotion || !this.isEnabled) {
            return;
        }

        this.startTime = performance.now() - this.elapsed * 1000;
        const loop = (now) => {
            this.elapsed = (now - this.startTime) / 1000;
            this.renderFrame(this.elapsed);
            this.rafId = requestAnimationFrame(loop);
        };
        this.rafId = requestAnimationFrame(loop);
    }

    pause() {
        if (this.rafId !== null) {
            cancelAnimationFrame(this.rafId);
            this.rafId = null;
        }
    }

    renderFrame(timeSec) {
        const gl = this.gl;
        if (!gl || !this.program) return;

        // Organic idle drift when pointer is inactive (great for mobile!)
        if (this.targetPointerActive < 0.1) {
            this.targetPointer.x = 0.5 + Math.sin(timeSec * 0.42) * 0.16;
            this.targetPointer.y = 0.46 + Math.cos(timeSec * 0.31) * 0.1;
        }

        this.pointer.x += (this.targetPointer.x - this.pointer.x) * 0.08;
        this.pointer.y += (this.targetPointer.y - this.pointer.y) * 0.08;
        this.pointerActive += (this.targetPointerActive - this.pointerActive) * 0.06;

        gl.clearColor(0, 0, 0, 0);
        gl.clear(gl.COLOR_BUFFER_BIT);

        gl.uniform1f(this.uniforms.uTime, timeSec);
        gl.uniform2f(this.uniforms.uResolution, this.canvas.width, this.canvas.height);
        gl.uniform2f(this.uniforms.uPointer, this.pointer.x, this.pointer.y);
        gl.uniform1f(this.uniforms.uPointerActive, this.pointerActive);
        gl.uniform1f(this.uniforms.uScrollProgress, this.scrollProgress);
        gl.uniform1f(this.uniforms.uAudioEnergy, this.audioEnergy);
        gl.uniform3fv(this.uniforms.uPrimaryColor, this.primaryColor);
        gl.uniform3fv(this.uniforms.uSecondaryColor, this.secondaryColor);
        gl.uniform1f(this.uniforms.uIsMobile, this.isMobile ? 1.0 : 0.0);

        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }

    destroy() {
        this.pause();
        window.removeEventListener('resize', this._onResize);
        document.removeEventListener('visibilitychange', this._onVisibility);
        if (this._observer) {
            this._observer.disconnect();
        }
    }
}
