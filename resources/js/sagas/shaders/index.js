import { VERTEX_SHADER } from './common.glsl';

const SHADER_LOADERS = {
    'lumos-mist': () => import('./lumos-mist.glsl'),
    'spice-wind': () => import('./spice-wind.glsl'),
    'ember-ring': () => import('./ember-ring.glsl'),
    'gotham-rain': () => import('./gotham-rain.glsl'),
    'matrix-rain': () => import('./matrix-rain.glsl'),
    'hyperspace-stars': () => import('./hyperspace-stars.glsl'),
    'mockingjay-fire': () => import('./mockingjay-fire.glsl'),
    'black-pearl-fog': () => import('./black-pearl-fog.glsl'),
    'isla-nublar-rain': () => import('./isla-nublar-rain.glsl'),
    'continental-neon': () => import('./continental-neon.glsl'),
    'berk-aurora': () => import('./berk-aurora.glsl'),
    'faction-shatter': () => import('./faction-shatter.glsl'),
    'imf-fuse': () => import('./imf-fuse.glsl'),
    'bond-gunbarrel': () => import('./bond-gunbarrel.glsl'),
    'crystal-tiara-sparkle': () => import('./crystal-tiara-sparkle.glsl'),
    'jade-chi-petals': () => import('./jade-chi-petals.glsl'),
    'nitro-street-blur': () => import('./nitro-street-blur.glsl'),
    'nostromo-bio-radar': () => import('./nostromo-bio-radar.glsl'),
    'wasteland-sandstorm': () => import('./wasteland-sandstorm.glsl'),
    'mystery-fog': () => import('./mystery-fog.glsl'),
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
