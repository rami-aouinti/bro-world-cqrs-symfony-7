export async function tableXlsx(columns,rows,t=x=>x){
 const fields=columns.filter(c=>typeof c.exportValue==='function');
 if(!fields.length||rows.length>10000)throw new Error('Invalid export size');
 const {Workbook}=await import('exceljs');
 const book=new Workbook();
 const sheet=book.addWorksheet('Data',{views:[{state:'frozen',ySplit:1}]});
 sheet.columns=fields.map(c=>({header:String(t(c.title)),width:Math.max(14,Math.min(50,String(t(c.title)).length+8))}));
 for(const row of rows){
  sheet.addRow(fields.map(c=>{
   const value=c.exportValue(row);
   if(value==null)return null;
   if(typeof value==='number'&&Number.isFinite(value))return value;
   if(typeof value==='boolean')return value;
   // Never pass objects (including formula and hyperlink objects) to ExcelJS.
   return String(value).slice(0,32767);
  }));
 }
 sheet.getRow(1).font={bold:true,color:{argb:'FFFFFFFF'}};
 sheet.getRow(1).fill={type:'pattern',pattern:'solid',fgColor:{argb:'FF24364B'}};
 sheet.autoFilter={from:{row:1,column:1},to:{row:1,column:fields.length}};
 return book.xlsx.writeBuffer();
}
