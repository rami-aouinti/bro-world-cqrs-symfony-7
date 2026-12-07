<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Export;
use App\Catalog\Application\Worker\PermanentJobFailure;

final class CatalogWorkbook
{
 public function render(iterable $rows):string{
  $sheet=tmpfile();
  if($sheet===false)throw new \RuntimeException('Temporary export storage unavailable');
  $path=false;
  try{
   $path=tempnam(sys_get_temp_dir(),'catalog-xlsx-');
   if($path===false)throw new \RuntimeException('Temporary export storage unavailable');
   $this->write($sheet,'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');
   $this->row($sheet,['ID','Name','SKU','Price (minor units)','Currency','Status','Version']);
   foreach($rows as $row)$this->row($sheet,[$row['id'],$row['name'],$row['sku']??'',(int)$row['cents'],$row['currency'],$row['status'],(int)$row['version']]);
   $this->write($sheet,'</sheetData></worksheet>');
   if(!fflush($sheet))throw new \RuntimeException('Worksheet flush failed');
   $zip=new \ZipArchive();
   if($zip->open($path,\ZipArchive::OVERWRITE)!==true)throw new \RuntimeException('Cannot create workbook');
   try{
    $parts=[
     '[Content_Types].xml'=>'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/products.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
     '_rels/.rels'=>$this->rel('officeDocument','xl/workbook.xml'),
     'xl/workbook.xml'=>'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Products" sheetId="1" r:id="rId1"/></sheets></workbook>',
     'xl/_rels/workbook.xml.rels'=>$this->rel('worksheet','worksheets/products.xml')
    ];
    foreach($parts as $name=>$content)if(!$zip->addFromString($name,$content))throw new \RuntimeException('Workbook write failed');
    if(!$zip->addFile(stream_get_meta_data($sheet)['uri'],'xl/worksheets/products.xml'))throw new \RuntimeException('Worksheet write failed');
   }finally{if(!$zip->close())throw new \RuntimeException('Workbook close failed');}
   clearstatcache(true,$path);
   $size=filesize($path);
   if($size===false)throw new \RuntimeException('Cannot determine workbook size');
   if($size>8*1024*1024)throw new PermanentJobFailure('Workbook exceeds export size limit');
   $bytes=file_get_contents($path);if($bytes===false)throw new \RuntimeException('Workbook read failed');return $bytes;
  }finally{fclose($sheet);if($path!==false)unlink($path);}
 }
 private function write($stream,string $xml):void{if(fwrite($stream,$xml)!==strlen($xml))throw new \RuntimeException('Worksheet write failed');}
 private function row($stream,array $cells):void{
  $xml='<row>';
  foreach($cells as $value){
   if(is_int($value)){$xml.='<c t="n"><v>'.$value.'</v></c>';continue;}
   $text=mb_substr((string)$value,0,32767);$text=preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u','',$text)??'';
   $xml.='<c t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($text,ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</t></is></c>';
  }
  $this->write($stream,$xml.'</row>');
 }
 private function rel(string $type,string $target):string{return '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/'.$type.'" Target="'.$target.'"/></Relationships>';}
}
