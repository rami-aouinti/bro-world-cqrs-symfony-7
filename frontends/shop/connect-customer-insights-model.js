export function connectionUsage(data){
 const used=data?.usage?.connections,limit=data?.limits?.connections;
 if(data?.subscription?.eligible!==true||!Number.isSafeInteger(used)||used<0||!Number.isSafeInteger(limit)||limit<=0)return null;
 return {used,limit,remaining:Math.max(0,limit-used),overLimit:used>limit};
}
export function teamRoles(data){
 return ['owner','admin','member','viewer'].map(role=>{const count=data?.roles?.[role];return {role,count:Number.isSafeInteger(count)&&count>=0?count:null}});
}
