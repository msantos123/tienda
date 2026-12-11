import { route as ziggyRoute } from '../../vendor/tightenco/ziggy';

/**
 * Wrapper de Ziggy para las rutas de la aplicación.
 */
export function route(name, params, absolute, config) {
    return ziggyRoute(name, params, absolute, config);
}

export default route;
