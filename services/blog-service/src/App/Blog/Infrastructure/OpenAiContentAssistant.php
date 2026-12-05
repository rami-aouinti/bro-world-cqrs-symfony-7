<?php
declare(strict_types=1);
namespace App\Blog\Infrastructure;
use App\Blog\Application\ContentAssistantProvider;

final readonly class OpenAiContentAssistant implements ContentAssistantProvider
{
    public function __construct(private string $apiKey, private string $model, private string $provider) {}
    public function generate(string $instruction,string $input): array
    {
        if ($this->provider !== 'openai' || $this->apiKey === '' || $this->model === '') {
            throw new \RuntimeException('AI assistant is disabled or not configured.');
        }
        $body = json_encode(['model'=>$this->model,'instructions'=>$instruction,'input'=>$input,'max_output_tokens'=>1200,'store'=>false],JSON_THROW_ON_ERROR);
        $curl = curl_init('https://api.openai.com/v1/responses');
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$this->apiKey,'Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>45,CURLOPT_FOLLOWLOCATION=>false]);
        try {
            $raw = curl_exec($curl);
            $status = curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
        } finally { curl_close($curl); }
        if (!is_string($raw) || $status<200 || $status>=300) throw new \RuntimeException('AI provider unavailable.');
        $data = json_decode($raw,true,flags:JSON_THROW_ON_ERROR);
        $parts=[];
        foreach ($data['output'] ?? [] as $item) {
            if (($item['type']??null)!=='message') continue;
            foreach ($item['content']??[] as $part) if (($part['type']??null)==='output_text' && is_string($part['text']??null)) $parts[]=$part['text'];
        }
        $text=trim(implode("\n",$parts));
        if ($text==='') throw new \RuntimeException('AI provider returned no text.');
        return ['text'=>$text,'input_tokens'=>(int)($data['usage']['input_tokens']??0),'output_tokens'=>(int)($data['usage']['output_tokens']??0)];
    }
}
