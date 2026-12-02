<?php

declare(strict_types=1);

namespace Tests;

use App\Returns\Domain\ReturnLine;
use App\Returns\Domain\ReturnRequest;
use App\Returns\Domain\ReturnStatus;
use PHPUnit\Framework\TestCase;

final class ReturnRequestTest extends TestCase
{
    public function testApprovesRequestedReturn(): void
    {
        $request = $this->request([new ReturnLine('order-line-1', 1)]);
        self::assertSame(ReturnStatus::Requested, $request->status());
        self::assertNull($request->decision());

        $at = $request->requestedAt->modify('+1 day');
        $request->approve('admin-1', $at);

        self::assertSame(ReturnStatus::Approved, $request->status());
        self::assertSame('admin-1', $request->decision()?->actorId);
        self::assertSame($at, $request->decision()?->at);
    }

    public function testRejectionRecordsReasonAndCannotBeOverwritten(): void
    {
        $request = $this->request([new ReturnLine('order-line-1', 2)]);
        $at = $request->requestedAt->modify('+1 day');
        $request->reject('admin-1', $at, 'Outside the return window');

        self::assertSame(ReturnStatus::Rejected, $request->status());
        self::assertSame('Outside the return window', $request->decision()?->reason);
        $this->expectException(\DomainException::class);
        $request->approve('admin-2', $at);
    }

    public function testRejectsDuplicateLines(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->request([new ReturnLine('order-line-1', 1), new ReturnLine('order-line-1', 2)]);
    }

    public function testRejectsNonPositiveQuantity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ReturnLine('order-line-1', 0);
    }

    public function testRejectsDecisionBeforeRequest(): void
    {
        $request = $this->request([new ReturnLine('order-line-1', 1)]);
        $this->expectException(\DomainException::class);
        $request->approve('admin-1', $request->requestedAt->modify('-1 second'));
    }

    /** @param list<ReturnLine> $lines */
    private function request(array $lines): ReturnRequest
    {
        return ReturnRequest::request(
            '4915af27-0f47-4a57-9024-68e9ea469a4d',
            '349c2774-6cb2-4c54-9eb3-974dc4d56876',
            $lines,
            'Wrong size',
            new \DateTimeImmutable('2026-12-02T12:00:00Z'),
        );
    }
}
