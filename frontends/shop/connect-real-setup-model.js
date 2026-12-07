import {validatePreview} from './connect-setup-model.js';
export function shopwareDraftPayload(name,endpoint,clientId,clientSecret){
 const draft=validatePreview(name,endpoint,'shopware');
 for(const value of [clientId,clientSecret]){
  if(typeof value!=='string'||!value.trim()||new TextEncoder().encode(value).length>4096)throw new Error('Both credential fields are required (maximum 4096 UTF-8 bytes each).');
 }
 return {connector:'shopware',name:draft.name,endpoint:draft.origin,credentials:{client_id:clientId,client_secret:clientSecret}};
}
export function draftCreationError(status){
 switch(status){
  case 400:return 'Invalid configuration or unapproved endpoint.';
  case 403:return 'You do not have permission to create this connector.';
  case 404:return 'Connector creation is disabled.';
  case 409:return 'Your subscription connection quota has been reached.';
  case 429:return 'Too many requests. Wait before trying again.';
  default:return 'Creation could not be confirmed. Refresh the connector list before trying again.';
 }
}
