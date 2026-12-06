/** Static, trusted application routes. Authorization remains server-side. */
export function defineRoutes(routes) {
  const paths = new Set();
  return Object.freeze(routes.map(route => {
    if (typeof route.path !== 'string' || (route.path !== '*' && !route.path.startsWith('/')) || typeof route.render !== 'function') {
      throw new TypeError('Invalid application route');
    }
    if (paths.has(route.path)) throw new Error('Duplicate route: ' + route.path);
    paths.add(route.path);
    return Object.freeze({...route});
  }));
}
