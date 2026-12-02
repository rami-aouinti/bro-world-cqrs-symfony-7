<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
final readonly class InvoiceAttachmentReader
{
 public function __construct(private string $endpoint,private string $bucket,private string $region,private string $accessKey,private string $secretKey){}
 public function read(string $id,string $checksum):string{
  if($this->endpoint===''||$this->accessKey===''||$this->secretKey===''||!defined('CURLOPT_AWS_SIGV4'))throw new \RuntimeException('Invoice attachment storage not configured');
  $curl=curl_init(rtrim($this->endpoint,'/').'/'.rawurlencode($this->bucket).'/invoices/'.rawurlencode($id).'.pdf');
  curl_setopt_array($curl,[CURLOPT_AWS_SIGV4=>'aws:amz:'.$this->region.':s3',CURLOPT_USERPWD=>$this->accessKey.':'.$this->secretKey,CURLOPT_HTTPHEADER=>['x-amz-content-sha256: '.hash('sha256','')],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>15,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_MAXFILESIZE=>10*1024*1024]);
  $pdf=curl_exec($curl);
  if(!is_string($pdf)||curl_getinfo($curl,CURLINFO_RESPONSE_CODE)!==200||!str_starts_with($pdf,'%PDF-')||!hash_equals($checksum,hash('sha256',$pdf)))throw new \RuntimeException('Invoice attachment unavailable or invalid');
  return $pdf;
 }
}
