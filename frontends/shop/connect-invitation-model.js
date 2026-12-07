const uuid=/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i;
export function invitationAcceptance(org,token){
 const id=typeof org==='string'?org.trim():'',secret=typeof token==='string'?token.trim():'';
 if(!uuid.test(id)||!/^[a-f0-9]{64}$/.test(secret))throw new Error('Enter a valid organization ID and invitation code.');
 return {path:'/api/integration/saas/customer/organizations/'+encodeURIComponent(id)+'/invitations/accept',body:{token:secret},organization:id};
}
export function invitationRevokePath(org,id){
 if(typeof org!=='string'||typeof id!=='string'||!uuid.test(org)||!uuid.test(id))throw new Error('Invalid invitation.');
 return '/api/integration/saas/customer/organizations/'+encodeURIComponent(org)+'/invitations/'+encodeURIComponent(id)+'/revoke';
}
export function invitationError(status){
 if(status===404)return 'Invitation operations are not available in this environment.';
 if(status===401||status===403)return 'Invitation unavailable for this account.';
 if(status===429)return 'Too many requests. Try again later.';
 return 'The operation could not be confirmed. Refresh before trying again.';
}
