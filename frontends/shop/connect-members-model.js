const uuid=/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
export const editableRoles=Object.freeze(['admin','member','viewer']);
export function memberPath(organization,member){
 if(!uuid.test(organization)||!uuid.test(member))throw new Error('Invalid member reference');
 return '/api/integration/saas/customer/organizations/'+organization+'/members/'+member;
}
export function canManageMember(member,writes){
 return writes===true&&typeof member?.id==='string'&&uuid.test(member.id)&&editableRoles.includes(member.role);
}
export function memberMutation(action,role){
 if(action==='remove')return {method:'DELETE'};
 if(action==='role'&&editableRoles.includes(role))return {method:'PATCH',body:{role}};
 throw new Error('Invalid member action');
}
