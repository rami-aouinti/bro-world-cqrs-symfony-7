import React from 'react';
import '../shared/style.css';
export default {decorators:[(Story,context)=><div data-theme={context.globals.theme||'light'}><Story/></div>],globalTypes:{theme:{description:'Theme',toolbar:{icon:'circlehollow',items:['light','dark']}}}};
