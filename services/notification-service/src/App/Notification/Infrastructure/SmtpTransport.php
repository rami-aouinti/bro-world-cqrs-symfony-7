<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
use App\Notification\Domain\{EmailNotification,Notification};
final readonly class SmtpTransport implements Transport {
 public function __construct(private string $dsn,private string $sender,private InvoiceAttachmentReader $attachments){}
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
  $url=parse_url($this->dsn);if(!is_array($url)||!in_array($url['scheme']??'',['smtp','smtps'],true)||empty($url['host']))throw new \RuntimeException('Invalid SMTP settings');
  $subject='=?UTF-8?B?'.base64_encode($notification->subject).'?=';
  $message="From: <".$this->sender.">\r\nTo: <".$notification->recipient.">\r\nSubject: ".$subject."\r\nMessage-ID: <".$id."@bro-world.local>\r\nDate: ".gmdate('D, d M Y H:i:s').' +0000'."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($notification->body),76,"\r\n");
  if($notification->html!==null){
   $message=self::alternative($message,$notification->body,$notification->html);
  }
  if($notification->invoiceId!==null){
   $pdf=$this->attachments->read($notification->invoiceId,$notification->sha256);
   $boundary='bw_'.bin2hex(random_bytes(16));
   $headers=substr($message,0,strpos($message,"Content-Type: text/plain"));
   $message=$headers."Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n\r\n--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($notification->body),76,"\r\n")."--$boundary\r\nContent-Type: application/pdf\r\nContent-Disposition: attachment; filename=\"".$notification->invoiceNumber.".pdf\"\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($pdf),76,"\r\n")."--$boundary--\r\n";
  }
  $stream=fopen('php://temp','w+');if($stream===false)throw new \RuntimeException('SMTP stream unavailable');fwrite($stream,$message);rewind($stream);
  $ch=curl_init($url['scheme'].'://'.$url['host'].':'.($url['port']??($url['scheme']==='smtps'?465:587)));if($ch===false){fclose($stream);throw new \RuntimeException('SMTP unavailable');}
  try{$opts=[CURLOPT_MAIL_FROM=>'<'.$this->sender.'>',CURLOPT_MAIL_RCPT=>['<'.$notification->recipient.'>'],CURLOPT_UPLOAD=>true,CURLOPT_INFILE=>$stream,CURLOPT_INFILESIZE=>strlen($message),CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>20,CURLOPT_RETURNTRANSFER=>true,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2];if(isset($url['user'])){$opts[CURLOPT_USERNAME]=rawurldecode($url['user']);$opts[CURLOPT_PASSWORD]=rawurldecode($url['pass']??'');$opts[CURLOPT_USE_SSL]=CURLUSESSL_ALL;}curl_setopt_array($ch,$opts);if(curl_exec($ch)===false)throw new \RuntimeException('SMTP delivery failed');}finally{curl_close($ch);fclose($stream);}
 }
}
