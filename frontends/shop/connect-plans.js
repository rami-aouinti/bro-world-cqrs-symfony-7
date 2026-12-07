export const connectPlans=Object.freeze([
 Object.freeze({id:'starter',name:'Starter',monthlyCents:4900,connections:1,products:1000}),
 Object.freeze({id:'professional',name:'Professional',monthlyCents:14900,connections:5,products:20000}),
 Object.freeze({id:'enterprise',name:'Enterprise',monthlyCents:49900,connections:25,products:100000}),
]);
export const connectPrice=(cents,locale='en-IE')=>new Intl.NumberFormat(locale,{style:'currency',currency:'EUR',maximumFractionDigits:0}).format(cents/100);
