<?php
declare(strict_types=1);
namespace Tests\App\Shipping\Domain;
use App\Shipping\Domain\ShipmentTransitionPolicy;
use PHPUnit\Framework\TestCase;
final class ShipmentTransitionPolicyTest extends TestCase
{
    /** @dataProvider transitions */
    public function testTransition(?string $current,string $next,string $expected):void {
        self::assertSame($expected,(new ShipmentTransitionPolicy())->evaluate($current,$next));
    }
    public static function transitions():iterable {
        yield 'start preparing'=>[null,'preparing',ShipmentTransitionPolicy::APPLY];
        yield 'prepare to ship'=>['preparing','shipped',ShipmentTransitionPolicy::APPLY];
        yield 'ship to deliver'=>['shipped','delivered',ShipmentTransitionPolicy::APPLY];
        yield 'duplicate preparing'=>['preparing','preparing',ShipmentTransitionPolicy::APPLY];
        yield 'delivered arrives first'=>[null,'delivered',ShipmentTransitionPolicy::DEFER];
        yield 'shipped arrives first'=>[null,'shipped',ShipmentTransitionPolicy::DEFER];
        yield 'delivered before shipped'=>['preparing','delivered',ShipmentTransitionPolicy::DEFER];
        yield 'regressive transition'=>['shipped','preparing',ShipmentTransitionPolicy::IGNORE];
        yield 'after delivered'=>['delivered','shipped',ShipmentTransitionPolicy::IGNORE];
    }
}
