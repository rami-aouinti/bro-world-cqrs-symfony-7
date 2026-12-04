<?php
declare(strict_types=1);
require __DIR__.'/../src/Homepage.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if ($_SERVER['REQUEST_METHOD']!=='GET') {http_response_code(405);header('Allow: GET');echo '{}';return;}
if ($path==='/health') {echo '{"status":"ok"}';return;}
if ($path!=='/api/homepage/public') {http_response_code(404);echo '{}';return;}
$base=rtrim(getenv('KONG_INTERNAL_URL')?:'http://kong:8000','/');
$fetch=static function(string $path) use($base): ?array {
    $context=stream_context_create(['http'=>['timeout'=>2,'follow_location'=>0,'header'=>"Accept: application/json\r\n"]]);
    $raw=@file_get_contents($base.$path,false,$context);
    if ($raw===false) return null;
    $data=json_decode($raw,true);
    return is_array($data)&&is_array($data['items']??null)?$data:null;
};
$home=new \Homepage\Homepage($fetch,require __DIR__.'/../config/slides.php');
echo json_encode($home->read(),JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
