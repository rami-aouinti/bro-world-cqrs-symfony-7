<?php
declare(strict_types=1);
use App\Blog\Application\{ContentAssistant,ContentAssistantProvider};
require __DIR__.'/../src/App/Blog/Application/ContentAssistantProvider.php';
require __DIR__.'/../src/App/Blog/Application/ContentAssistant.php';
$fake=new class implements ContentAssistantProvider {
    public function generate(string $instruction,string $input):array { return ['text'=>str_repeat('a',100),'input_tokens'=>12,'output_tokens'=>20]; }
};
$assistant=new ContentAssistant($fake);
$r=$assistant->suggest(['task'=>'seo_title','locale'=>'fr','text'=>'Example']);
if (strlen($r['text'])!==60 || $r['input_tokens']!==12) throw new RuntimeException('Invalid SEO limit or usage');
try { $assistant->suggest(['task'=>'unknown','text'=>'Example']); throw new RuntimeException('Invalid task accepted'); } catch (InvalidArgumentException) {}
echo "Content assistant checks passed.\n";
