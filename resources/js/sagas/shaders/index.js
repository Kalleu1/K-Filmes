import { VERTEX_SHADER } from './common.glsl';

const SHADER_LOADERS = {
    'lumos-mist': () => import('./lumos-mist.glsl'),
    'spice-wind': () => import('./spice-wind.glsl'),
    'ember-ring': () => import('./ember-ring.glsl'),
    'gotham-rain': () => import('./gotham-rain.glsl'),
    'matrix-rain': () => import('./matrix-rain.glsl'),
    'hyperspace-stars': () => import('./hyperspace-stars.glsl'),
    'cinema-grain': () => import('./cinema-grain.glsl'),
};

export { VERTEX_SHADER };

export async function loadFragmentShader(name) {
    const loader = SHADER_LOADERS[name] || SHADER_LOADERS['cinema-grain'];
    try {
        const mod = await loader();
        return mod.default;
    } catch {
        const fallback = await SHADER_LOADERS['cinema-grain']();
        return fallback.default;
    }
}
