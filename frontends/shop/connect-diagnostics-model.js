const uuid=/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i;
export function draftPath(org,draft,action){
 if(typeof org!=='string'||!uuid.test(org))throw new Error('Invalid organization reference');
 const base='/api/integration/saas/customer/organizations/'+org+'/connector-drafts';
 if(draft===undefined&&action===undefined)return base;
 if(typeof draft!=='string'||!uuid.test(draft)||!['test','diagnostics'].includes(action))throw new Error('Invalid diagnostic reference');
 return base+'/'+draft+'/'+action;
}
const states=Object.freeze({
 started:['In progress','neutral'],authenticated:['OAuth authenticated','success'],authentication_failed:['Authentication failed','danger'],product_read_allowed:['Product read verified','success'],product_access_denied:['Product permission denied','danger'],unavailable:['Unavailable','neutral']
});
export function diagnosticStatus(status){return Object.hasOwn(states,status)?{label:states[status][0],tone:states[status][1]}:{label:'Unknown status',tone:'neutral'}}
export function diagnosticError(status){
 if(status===429)return 'Diagnostic limit reached. Wait before trying again.';
 if(status===403)return 'Your current permissions do not allow this test.';
 if(status===404)return 'Diagnostics are not enabled.';
 return 'Diagnostic unavailable. Refresh the history before retrying.';
}
export function canTestDraft(data,draft){return data?.test_enabled===true&&typeof draft?.id==='string'&&uuid.test(draft.id)&&draft.connector==='shopware'}
