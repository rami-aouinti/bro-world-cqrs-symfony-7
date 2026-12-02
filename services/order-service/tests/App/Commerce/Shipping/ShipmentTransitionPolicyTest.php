<?php
declare(strict_types=1);

namespace Tests\App\Commerce\Shipping;

use App\Commerce\Shipping\ShipmentTransitionPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ShipmentTransitionPolicyTest extends TestCase
{
    #[DataProvider('validTransitions')]
    public function testValidAndIdempotentTransitionsAreApplied(?string $current, string $target): void
    {
        self::assertSame(ShipmentTransitionPolicy::APPLY, (new ShipmentTransitionPolicy())->evaluate($current, $target));
    }

    public static function validTransitions(): iterable
    {
        yield 'start preparing' => [null, 'preparing'];
        yield 'repeat preparing' => ['preparing', 'preparing'];
        yield 'ship after preparing' => ['preparing', 'shipped'];
        yield 'repeat shipped' => ['shipped', 'shipped'];
        yield 'deliver after shipped' => ['shipped', 'delivered'];
        yield 'repeat delivered' => ['delivered', 'delivered'];
    }

    #[DataProvider('deferredTransitions')]
    public function testEventsWithMissingPredecessorsAreDeferred(?string $current, string $target): void
    {
        self::assertSame(ShipmentTransitionPolicy::DEFER, (new ShipmentTransitionPolicy())->evaluate($current, $target));
    }

    public static function deferredTransitions(): iterable
    {
        yield 'shipped before preparing' => [null, 'shipped'];
        yield 'delivered before preparing' => [null, 'delivered'];
        yield 'delivered before shipped' => ['preparing', 'delivered'];
    }

    #[DataProvider('regressiveTransitions')]
    public function testRegressiveOrUnknownTransitionsAreIgnored(?string $current, string $target): void
    {
        self::assertSame(ShipmentTransitionPolicy::IGNORE, (new ShipmentTransitionPolicy())->evaluate($current, $target));
    }

    public static function regressiveTransitions(): iterable
    {
        yield 'preparing after shipped' => ['shipped', 'preparing'];
        yield 'shipped after delivered' => ['delivered', 'shipped'];
        yield 'unknown target' => ['preparing', 'returned'];
        yield 'unknown current state' => ['unexpected', 'delivered'];
    }
}
