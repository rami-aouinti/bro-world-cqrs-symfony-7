<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\StrictSmsFormParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StrictSmsFormParserTest extends TestCase
{
    public function testFormDecoding(): void
    {
        self::assertSame(['MessageSid'=>'SM123','note'=>'a+b c'], (new StrictSmsFormParser())->parse('MessageSid=SM123&note=a%2Bb+c'));
    }

    #[DataProvider('invalidForms')]
    public function testInvalidForms(string $body): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new StrictSmsFormParser())->parse($body);
    }

    public static function invalidForms(): iterable
    {
        foreach (['','status=sent&status=delivered','status=sent&%73tatus=delivered','status[]=delivered','status=%GG','status=%00','status=%FF','status','status='.str_repeat('a',32768)] as $body) {
            yield [$body];
        }
    }
}
