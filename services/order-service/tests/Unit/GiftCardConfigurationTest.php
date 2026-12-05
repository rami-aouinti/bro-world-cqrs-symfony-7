<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\Commerce\GiftCardLedger;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class GiftCardConfigurationTest extends TestCase
{
    public function testServerOwnsCurrencyAndNormalizesPersonalization(): void
    {
        $config = GiftCardLedger::configuration(['amount_cents'=>5000,'design'=>'Classic','currency'=>'USD','sender'=>' Alice ']);
        self::assertSame(['amount_cents'=>5000,'currency'=>'EUR','design'=>'Classic','sender'=>'Alice','recipient'=>'','message'=>''],$config);
    }

    #[DataProvider('invalidConfigurations')]
    public function testRejectsInvalidConfiguration(array $input): void
    {
        $this->expectException(\InvalidArgumentException::class);
        GiftCardLedger::configuration($input);
    }

    public static function invalidConfigurations(): iterable
    {
        yield [['amount_cents'=>1,'design'=>'Classic']];
        yield [['amount_cents'=>'5000','design'=>'Classic']];
        yield [['amount_cents'=>5000,'design'=>'unknown']];
        yield [['amount_cents'=>5000,'design'=>'Classic','message'=>str_repeat('x',241)]];
        yield [['amount_cents'=>5000,'design'=>'Classic','sender'=>[]]];
    }
}
