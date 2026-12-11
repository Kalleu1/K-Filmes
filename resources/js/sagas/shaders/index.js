import { VERTEX_SHADER } from './common.glsl';
import lumosMist from './lumos-mist.glsl';
import spiceWind from './spice-wind.glsl';
import cinemaGrain from './cinema-grain.glsl';

const SHADER_REGISTRY = {
    'lumos-mist': lumosMist,
    'spice-wind': spiceWind,
    'cinema-grain': cinemaGrain,
};

export { VERTEX_SHADER };

export function getFragmentShader(name) {
    return SHADER_REGISTRY[name] || SHADER_REGISTRY['cinema-grain'];
}
