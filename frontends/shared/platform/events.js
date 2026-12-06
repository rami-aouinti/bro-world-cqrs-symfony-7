/** In-memory events for UI coordination, not durable business events. */
export function createEventBus({onError=()=>{}}={}) {
  const listeners=new Map();
  function subscribe(topic,listener) {
    if(typeof topic!=='string'||!topic||typeof listener!=='function')throw new TypeError('Invalid subscription');
    const entries=listeners.get(topic)||new Set();
    entries.add(listener);listeners.set(topic,entries);
    return ()=>{entries.delete(listener);if(!entries.size&&listeners.get(topic)===entries)listeners.delete(topic);};
  }
  function publish(topic,payload) {
    for(const listener of [...(listeners.get(topic)||[])]) {
      try {Promise.resolve(listener(payload)).catch(onError);} catch(error){onError(error);}
    }
  }
  return Object.freeze({subscribe,publish});
}
