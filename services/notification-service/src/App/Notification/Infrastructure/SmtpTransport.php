<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
use App\Notification\Domain\{EmailNotification,Notification};
final readonly class SmtpTransport implements Transport {
 public function __construct(private string $dsn,private string $sender,private InvoiceAttachmentReader $attachments,private string $shopOrigin=''){}
 public static function alternative(string $message,string $text,string $html):string{
  $boundary='bw_'.bin2hex(random_bytes(16));
  $headers=substr($message,0,strpos($message,"Content-Type: text/plain"));
  $out=$headers."Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n\r\n";
  foreach(['text/plain'=>$text,'text/html'=>$html] as $type=>$body){
   $out.="--$boundary\r\nContent-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($body),76,"\r\n");
  }
  return $out."--$boundary--\r\n";
 }
 public function send(Notification $notification,string $id):void{
  if(!$notification instanceof EmailNotification||!filter_var($this->sender,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$this->sender))throw new \RuntimeException('Email transport unavailable');
  $url=parse_url($this->dsn);
  if(!is_array($url)||!in_array($url['scheme']??'',['smtp','smtps'],true)||empty($url['host'])||isset($url['query'])||isset($url['fragment'])||!in_array($url['path']??'',['','/'],true)||isset($url['pass'])&&!isset($url['user']))throw new \RuntimeException('Invalid SMTP settings');
  $pdf=$notification->invoiceId===null?null:$this->attachments->read($notification->invoiceId,$notification->sha256??'');
  $invoiceHtml=null;
  if($pdf!==null&&$notification->invoiceNumber!==null&&$this->shopOrigin!==''){
   $number=$notification->invoiceNumber;
   $paid=$notification->subject==='Payment successful – invoice '.$number;
   if($paid||$notification->subject==='Your invoice '.$number){
    $invoiceHtml=\App\Notification\Application\InvoiceEmailTemplate::render($number,$paid,$this->shopOrigin)['html'];
   }
  }
  $message=MimeMessageBuilder::build($notification,$this->sender,$id,$pdf,$invoiceHtml);
  $stream=fopen('php://temp','w+');
  if($stream===false)throw new \RuntimeException('SMTP stream unavailable');
  $ch=null;
  try {
   if(fwrite($stream,$message)!==strlen($message)||!rewind($stream))throw new \RuntimeException('SMTP message preparation failed');
   $ch=curl_init($url['scheme'].'://'.$url['host'].':'.($url['port']??($url['scheme']==='smtps'?465:587)));
   if($ch===false)throw new \RuntimeException('SMTP unavailable');
   $opts=[CURLOPT_MAIL_FROM=>'<'.$this->sender.'>',CURLOPT_MAIL_RCPT=>['<'.$notification->recipient.'>'],CURLOPT_UPLOAD=>true,CURLOPT_INFILE=>$stream,CURLOPT_INFILESIZE=>strlen($message),CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>20,CURLOPT_RETURNTRANSFER=>true,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_SMTP|CURLPROTO_SMTPS,CURLOPT_FOLLOWLOCATION=>false];
   if(isset($url['user'])){
    $opts[CURLOPT_USERNAME]=rawurldecode($url['user']);
    $opts[CURLOPT_PASSWORD]=rawurldecode($url['pass']??'');
    $opts[CURLOPT_USE_SSL]=CURLUSESSL_ALL;
   }
   if(!curl_setopt_array($ch,$opts)||curl_exec($ch)===false)throw new \RuntimeException('SMTP delivery failed');
  } finally {
   if($ch instanceof \CurlHandle)curl_close($ch);
   fclose($stream);
  }
 }
}
