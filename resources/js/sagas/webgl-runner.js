import { VERTEX_SHADER, loadFragmentShader } from './shaders';

function parseRgbUniform(rgbString, fallback = [234, 184, 72]) {
    const parts = String(rgbString || '')
        .split(',')
        .map(v => parseFloat(v.trim()))
        .filter(n => !Number.isNaN(n));

    return parts.length >= 3
        ? [parts[0] / 255, parts[1] / 255, parts[2] / 255]
        : fallback.map(v => v / 255);
}

export default class SagaWebGLRunner {
    constructor(canvas, options = {}) {
        this.canvas = canvas;
        this.shaderName = options.shader || 'cinema-grain';
        this.primaryColor = parseRgbUniform(options.primaryRgb, [234, 184, 72]);
        this.secondaryColor = parseRgbUniform(options.secondaryRgb, [124, 168, 224]);
        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.isMobile = window.matchMedia('(max-width: 767px)').matches;
        this.frameIntervalMs = this.isMobile ? 33 : 22;

        this.gl = null;
        this.program = null;
        this.uniforms = {};
        this.rafId = null;
        this.lastFrameTime = 0;
        this.pointerHost = null;
        this.isVisible = true;
        this.isEnabled = options.initialEnabled !== false;
        this.startTime = performance.now();
        this.elapsed = 0;

        this.targetPointer = { x: 0.5, y: 0.44 };
        this.pointer = { x: 0.5, y: 0.44 };
        this.pointerActive = 0;
        this.targetPointerActive = 0;
        this.scrollProgress = 0;
        this.audioEnergy = 0;
        this.isDestroyed = false;

        this.init();
    }

    async init() {
        if (!this.canvas || this.isDestroyed) return;

        const fragmentSource = await loadFragmentShader(this.shaderName);
        if (this.isDestroyed || !this.canvas) return;

        const gl = this.canvas.getContext('webgl', {
            alpha: true,
            antialias: false,
            depth: false,
            stencil: false,
            powerPreference: 'low-power',
        });

        if (!gl) return;
        this.gl = gl;

        const vs = this.compileShader(gl.VERTEX_SHADER, VERTEX_SHADER);
        const fs = this.compileShader(gl.FRAGMENT_SHADER, fragmentSource);
        if (!vs || !fs) return;

        const program = gl.createProgram();
        gl.attachShader(program, vs);
        gl.attachShader(program, fs);
        gl.linkProgram(program);

        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
            console.warn('SagaWebGLRunner link error:', gl.getProgramInfoLog(program));
            return;
        }

        this.program = program;
        gl.useProgram(program);

        const buffer = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);

        const posLoc = gl.getAttribLocation(program, 'aPosition');
        gl.enableVertexAttribArray(posLoc);
        gl.vertexAttribPointer(posLoc, 2, gl.FLOAT, false, 0, 0);

        ['uTime', 'uResolution', 'uPointer', 'uPointerActive', 'uScrollProgress', 'uAudioEnergy', 'uPrimaryColor', 'uSecondaryColor', 'uIsMobile']
            .forEach(name => {
                this.uniforms[name] = gl.getUniformLocation(program, name);
            });

        gl.enable(gl.BLEND);
        gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);

        this.resize();
        this.bindEvents();
        this.canvas.style.opacity = this.isEnabled ? '1' : '0';

        if (this.isEnabled) {
            this.reducedMotion ? this.renderFrame(2.5) : this.start();
        }
    }

    compileShader(type, source) {
        const gl = this.gl;
        const shader = gl.createShader(type);
        gl.shaderSource(shader, source);
        gl.compileShader(shader);
        if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
            console.warn('SagaWebGLRunner compile error:', gl.getShaderInfoLog(shader));
            gl.deleteShader(shader);
            return null;
        }
        return shader;
    }

    resize() {
        if (!this.gl || !this.canvas) return;
        this.isMobile = window.matchMedia('(max-width: 767px)').matches;
        this.frameIntervalMs = this.isMobile ? 33 : 22;
        const dpr = Math.min(window.devicePixelRatio || 1, this.isMobile ? 1.15 : 1.5);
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
            if (this.reducedMotion && this.isEnabled) this.renderFrame(2.5);
        };

        this._onVisibility = () => {
            if (document.hidden) {
                this.pause();
            } else if (this.isVisible && this.isEnabled && !this.reducedMotion) {
                this.start();
            }
        };

        const host = this.canvas.parentElement || this.canvas;
        this.pointerHost = host;
        this._onPointerMove = (e) => {
            const rect = host.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            this.targetPointer.x = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
            this.targetPointer.y = Math.max(0, Math.min(1, 1 - (clientY - rect.top) / rect.height));
            this.targetPointerActive = 1;
        };
        this._onPointerLeave = () => { this.targetPointerActive = 0; };

        window.addEventListener('resize', this._onResize, { passive: true });
        document.addEventListener('visibilitychange', this._onVisibility);
        host.addEventListener('pointermove', this._onPointerMove, { passive: true });
        host.addEventListener('pointerdown', this._onPointerMove, { passive: true });
        host.addEventListener('pointerleave', this._onPointerLeave, { passive: true });

        if ('IntersectionObserver' in window) {
            this._observer = new IntersectionObserver((entries) => {
                this.isVisible = Boolean(entries[0]?.isIntersecting);
                (this.isVisible && this.isEnabled && !this.reducedMotion && !document.hidden)
                    ? this.start()
                    : this.pause();
            }, { threshold: 0.05 });
            this._observer.observe(this.canvas);
        }
    }

    setEnabled(enabled) {
        this.isEnabled = Boolean(enabled);
        this.canvas.style.opacity = this.isEnabled ? '1' : '0';
        if (!this.isEnabled) return this.pause();
        this.reducedMotion ? this.renderFrame(2.5) : (this.isVisible && !document.hidden && this.start());
    }

    setScrollProgress(progress) {
        this.scrollProgress = Math.max(0, Math.min(1, Number(progress) || 0));
    }

    setAudioEnergy(energy) {
        this.audioEnergy = Math.max(0, Math.min(1, Number(energy) || 0));
    }

    start() {
        if (!this.gl || !this.program || this.rafId !== null || this.reducedMotion || !this.isEnabled) return;
        this.startTime = performance.now() - this.elapsed * 1000;
        this.lastFrameTime = 0;
        const loop = (now) => {
            this.rafId = requestAnimationFrame(loop);
            if (this.lastFrameTime !== 0 && (now - this.lastFrameTime) < this.frameIntervalMs) {
                return;
            }
            this.lastFrameTime = now;
            this.elapsed = (now - this.startTime) / 1000;
            this.renderFrame(this.elapsed);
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
        this.isDestroyed = true;
        this.pause();
        window.removeEventListener('resize', this._onResize);
        document.removeEventListener('visibilitychange', this._onVisibility);
        if (this.pointerHost) {
            this.pointerHost.removeEventListener('pointermove', this._onPointerMove);
            this.pointerHost.removeEventListener('pointerdown', this._onPointerMove);
            this.pointerHost.removeEventListener('pointerleave', this._onPointerLeave);
        }
        this._observer?.disconnect();
    }
}
