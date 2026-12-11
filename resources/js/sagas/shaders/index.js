import { VERTEX_SHADER } from './common.glsl';
import lumosMist from './lumos-mist.glsl';
import spiceWind from './spice-wind.glsl';
import emberRing from './ember-ring.glsl';
import gothamRain from './gotham-rain.glsl';
import matrixRain from './matrix-rain.glsl';
import hyperspaceStars from './hyperspace-stars.glsl';
import cinemaGrain from './cinema-grain.glsl';

const SHADER_REGISTRY = {
    'lumos-mist': lumosMist,
    'spice-wind': spiceWind,
    'ember-ring': emberRing,
    'gotham-rain': gothamRain,
    'matrix-rain': matrixRain,
    'hyperspace-stars': hyperspaceStars,
    'cinema-grain': cinemaGrain,
};

export { VERTEX_SHADER };

export function getFragmentShader(name) {
    return SHADER_REGISTRY[name] || SHADER_REGISTRY['cinema-grain'];
}
