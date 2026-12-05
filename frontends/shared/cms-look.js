// CMS hotspot contract: only bounded coordinates, public product UUIDs and safe image URLs.
export function normalizeLook(value){
 try{const data=typeof value==='string'?JSON.parse(value):value;if(!data||typeof data.src!=='string'||typeof data.alt!=='string'||!data.alt.trim()||data.alt.length>255)return null;
 if(!data.src||data.src.length>2048||/[\\\u0000-\u0020\u007f]/.test(data.src)||data.src.startsWith('//'))return null;
 if(!data.src.startsWith('/')){const u=new URL(data.src);if(u.protocol!=='https:'||u.username||u.password)return null}
 const points=(Array.isArray(data.points)?data.points:[]).slice(0,10).filter(p=>p&&typeof p.id==='string'&&/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(p.id)&&Number.isFinite(p.x)&&Number.isFinite(p.y)&&p.x>=0&&p.x<=100&&p.y>=0&&p.y<=100).map(p=>({id:p.id,x:Math.round(p.x*10)/10,y:Math.round(p.y*10)/10}));
 return points.length?{src:data.src,alt:data.alt.trim(),points}:null;
 }catch{return null}
}
