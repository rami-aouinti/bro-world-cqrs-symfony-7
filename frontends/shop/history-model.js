import {validId} from './selection-model.js';
export const HISTORY_LIMIT=12;
export function recordView(ids,id){return validId(id)?[id,...ids.filter(x=>x!==id)].slice(0,HISTORY_LIMIT):ids}
