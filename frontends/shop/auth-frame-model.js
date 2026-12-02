// Only an authorization code or error from the current OIDC attempt is accepted.
// No access or refresh token is forwarded through the frame.
export function readAuthCallback(hash,expectedState){
 if(typeof hash!=='string'||!hash.startsWith('#')||typeof expectedState!=='string'||!expectedState)return null;
 const params=new URLSearchParams(hash.slice(1));
 if(params.getAll('state').length!==1||params.get('state')!==expectedState)return null;
 if(params.has('access_token')||params.has('refresh_token')||params.has('id_token'))return null;
 const code=params.get('code'),error=params.get('error');
 if(code&&error||params.getAll('code').length>1||params.getAll('error').length>1||(!code&&!error))return null;
 return {hash,error:error||null};
}
