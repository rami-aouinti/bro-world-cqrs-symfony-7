export function campaignDays(rows,month){
 const [year,m]=month.split('-').map(Number),first=Date.UTC(year,m-1,1),end=Date.UTC(year,m,1),out=[];
 for(let day=first;day<end;day+=86400000){
  const key=new Date(day).toISOString().slice(0,10);
  const items=rows.filter(row=>(!row.starts_at||Date.parse(row.starts_at)<day+86400000)&&(!row.ends_at||Date.parse(row.ends_at)>day)).sort((a,b)=>(b.priority||0)-(a.priority||0)||a.id.localeCompare(b.id));
  out.push({key,items,overlap:items.filter(x=>x.status==='active').length>1});
 }
 return out;
}
