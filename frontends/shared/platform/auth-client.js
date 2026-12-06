/** Keep credentials in the existing Keycloak adapter, not in application storage. */
export function createAuthenticatedCall({request, getSession, onSessionError}) {
  if(typeof request!=='function'||typeof getSession!=='function')throw new TypeError('Invalid auth client');
  return async function call(path, options={}) {
    let session;
    try { session=await getSession(); if(!session?.token)throw new Error('Connection required'); }
    catch(error){onSessionError?.(error);throw error;}
    if(options.signal?.aborted)throw new DOMException('Aborted','AbortError');
    return request(path,{...options,token:session.token});
  };
}
export function keycloakConfig(url) {
  return {url:url||'http://localhost:8081',realm:'bro-world',clientId:'platform-web'};
}
