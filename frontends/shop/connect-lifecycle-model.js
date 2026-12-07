import {draftPath} from './connect-diagnostics-model.js';
export function lifecyclePath(org,draft){return draftPath(org,draft,'test').slice(0,-5)}
export function lifecycleRequest(action,{name,clientId,clientSecret}={}){
 if(action==='delete')return {method:'DELETE'};
 if(action==='rename'){
  if(typeof name!=='string'||!name.trim()||new TextEncoder().encode(name.trim()).length>160)throw new Error('Invalid connector name.');
  return {method:'PATCH',body:{name:name.trim()}};
 }
 if(action==='rotate'){
  for(const value of [clientId,clientSecret])if(typeof value!=='string'||!value.trim()||new TextEncoder().encode(value).length>4096)throw new Error('Both credential fields are required.');
  return {method:'PATCH',body:{credentials:{client_id:clientId,client_secret:clientSecret}}};
 }
 throw new Error('Invalid action.');
}
