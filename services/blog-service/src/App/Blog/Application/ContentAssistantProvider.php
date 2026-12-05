<?php
declare(strict_types=1);
namespace App\Blog\Application;
interface ContentAssistantProvider
{
    /** @return array{text:string,input_tokens:int,output_tokens:int} */
    public function generate(string $instruction, string $input): array;
}
