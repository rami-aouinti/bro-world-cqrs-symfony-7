<?php

declare(strict_types=1);

namespace Tests;

use App\Reporting\Application\Payments\ConflictingPaymentMovement;
use App\Reporting\Application\Payments\GetPaymentSummary;
use App\Reporting\Domain\PaymentMovement;
use App\Reporting\Infrastructure\Payments\DbalPaymentMovementWriter;
use App\Reporting\Infrastructure\Payments\DbalPaymentSummaryReader;
use App\Shared\Infrastructure\Persistence\Doctrine\Migrations\Version20261202010000;
use App\Shared\Infrastructure\Persistence\Doctrine\Migrations\Version20261202020000;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\InvalidFieldNameException;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Tools\DsnParser;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class PaymentProjectionIntegrationTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $url = getenv('REPORTING_TEST_DATABASE_URL');
        if ($url === false || $url === '') {
            self::markTestSkipped('Set REPORTING_TEST_DATABASE_URL to a MySQL test database.');
        }

        $this->db = DriverManager::getConnection((new DsnParser(['mysql' => 'pdo_mysql']))->parse($url));
        require_once __DIR__.'/../migrations/Version20261202010000.php';
        $migration = new Version20261202010000($this->db, new NullLogger());
        $migration->up(new Schema());
        foreach ($migration->getSql() as $query) {
            $this->db->executeStatement(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $query->getStatement()));
        }

        require_once __DIR__.'/../migrations/Version20261202020000.php';
        $upgrade = new Version20261202020000($this->db, new NullLogger());
        $upgrade->up(new Schema());
        foreach ($upgrade->getSql() as $query) {
            $this->db->executeStatement($query->getStatement());
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $this->db->close();
        }
    }

    public function testProjectsCapturesByUtcDayAndCurrencyAndDeduplicatesRedelivery(): void
    {
        $writer = new DbalPaymentMovementWriter($this->db);
        $capture = $this->movement(1);
        $writer->record($capture);
        $writer->record($capture);
        $writer->record($this->movement(2, 'USD'));
        $writer->record($this->movement(3, 'EUR', '2026-12-02T00:00:00Z'));
        $writer->record($this->movement(4));

        $reader = new DbalPaymentSummaryReader($this->db);
        $summary = $reader->read(new GetPaymentSummary('2026-12-01', '2026-12-02'));

        self::assertNotNull($summary->latestIngestedAt);
        self::assertSame([
            ['day' => '2026-12-01', 'currency' => 'EUR', 'amountMinor' => '29998', 'captureCount' => 2, 'refundedMinor' => '0', 'refundCount' => 0, 'netMinor' => '29998'],
            ['day' => '2026-12-01', 'currency' => 'USD', 'amountMinor' => '14999', 'captureCount' => 1, 'refundedMinor' => '0', 'refundCount' => 0, 'netMinor' => '14999'],
        ], $summary->days);
        self::assertSame(4, (int) $this->db->fetchOne('SELECT COUNT(*) FROM reporting_payment_capture'));
    }

    public function testReportsRefundDeltasOnTheirOwnUtcDayEvenWhenDeliveredOutOfOrder(): void
    {
        $writer = new DbalPaymentMovementWriter($this->db);
        $partial = $this->movement(2, status: 'partially_refunded', amount: 3999);
        $final = $this->movement(3, timestamp: '2026-12-02T00:00:00Z', status: 'refunded', amount: 11000);
        $writer->record($final);
        $writer->record($partial);
        $writer->record($this->movement(1));
        $writer->record($partial);

        $summary = (new DbalPaymentSummaryReader($this->db))->read(new GetPaymentSummary('2026-12-01', '2026-12-03'));
        self::assertSame([
            ['day' => '2026-12-01', 'currency' => 'EUR', 'amountMinor' => '14999', 'captureCount' => 1, 'refundedMinor' => '3999', 'refundCount' => 1, 'netMinor' => '11000'],
            ['day' => '2026-12-02', 'currency' => 'EUR', 'amountMinor' => '0', 'captureCount' => 0, 'refundedMinor' => '11000', 'refundCount' => 1, 'netMinor' => '-11000'],
        ], $summary->days);
    }

    public function testRejectsConflictingDuplicate(): void
    {
        $writer = new DbalPaymentMovementWriter($this->db);
        $writer->record($this->movement(1));

        $this->expectException(ConflictingPaymentMovement::class);

        $writer->record($this->movement(1, 'USD'));
    }

    public function testRollsBackCaptureWhenProjectionWriteFails(): void
    {
        $this->db->executeStatement('ALTER TABLE reporting_daily_capture RENAME COLUMN currency TO broken_currency');
        $writer = new DbalPaymentMovementWriter($this->db);

        try {
            $writer->record($this->movement(1));
            self::fail('Expected the projection write to fail.');
        } catch (InvalidFieldNameException) {
            self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM reporting_payment_capture'));
        }
    }

    private function movement(
        int $sequence,
        string $currency = 'EUR',
        string $timestamp = '2026-12-01T23:59:59Z',
        string $status = 'captured',
        int $amount = 14999,
    ): PaymentMovement
    {
        return PaymentMovement::fromPayload([
            'event_id' => sprintf('1a78e313-1234-4567-8123-%012d', $sequence),
            'order_id' => sprintf('1a78e313-1234-4567-9123-%012d', $status === 'captured' ? $sequence : 1),
            'cents' => $amount,
            'currency' => $currency,
            'status' => $status,
            'aggregate_version' => $status === 'captured' ? 2 : $sequence + 1,
            'version' => 1,
            'occurred_at' => $timestamp,
        ]);
    }
}
