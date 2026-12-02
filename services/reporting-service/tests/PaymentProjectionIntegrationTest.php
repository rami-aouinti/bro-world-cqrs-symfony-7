<?php

declare(strict_types=1);

namespace Tests;

use App\Reporting\Application\Payments\ConflictingPaymentCapture;
use App\Reporting\Application\Payments\GetPaymentSummary;
use App\Reporting\Domain\PaymentCapture;
use App\Reporting\Infrastructure\Payments\DbalPaymentCaptureWriter;
use App\Reporting\Infrastructure\Payments\DbalPaymentSummaryReader;
use App\Shared\Infrastructure\Persistence\Doctrine\Migrations\Version20261202010000;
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
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $this->db->close();
        }
    }

    public function testProjectsCapturesByUtcDayAndCurrencyAndDeduplicatesRedelivery(): void
    {
        $writer = new DbalPaymentCaptureWriter($this->db);
        $capture = $this->capture(1);
        $writer->record($capture);
        $writer->record($capture);
        $writer->record($this->capture(2, 'USD'));
        $writer->record($this->capture(3, 'EUR', '2026-12-02T00:00:00Z'));
        $writer->record($this->capture(4));

        $reader = new DbalPaymentSummaryReader($this->db);
        $summary = $reader->read(new GetPaymentSummary('2026-12-01', '2026-12-02'));

        self::assertNotNull($summary->latestIngestedAt);
        self::assertSame([
            ['day' => '2026-12-01', 'currency' => 'EUR', 'amountMinor' => '29998', 'captureCount' => 2],
            ['day' => '2026-12-01', 'currency' => 'USD', 'amountMinor' => '14999', 'captureCount' => 1],
        ], $summary->days);
        self::assertSame(4, (int) $this->db->fetchOne('SELECT COUNT(*) FROM reporting_payment_capture'));
    }

    public function testRejectsConflictingDuplicate(): void
    {
        $writer = new DbalPaymentCaptureWriter($this->db);
        $writer->record($this->capture(1));

        $this->expectException(ConflictingPaymentCapture::class);

        $writer->record($this->capture(1, 'USD'));
    }

    public function testRollsBackCaptureWhenProjectionWriteFails(): void
    {
        $this->db->executeStatement('ALTER TABLE reporting_daily_capture RENAME COLUMN currency TO broken_currency');
        $writer = new DbalPaymentCaptureWriter($this->db);

        try {
            $writer->record($this->capture(1));
            self::fail('Expected the projection write to fail.');
        } catch (InvalidFieldNameException) {
            self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM reporting_payment_capture'));
        }
    }

    private function capture(int $sequence, string $currency = 'EUR', string $timestamp = '2026-12-01T23:59:59Z'): PaymentCapture
    {
        return PaymentCapture::fromPayload([
            'event_id' => sprintf('1a78e313-1234-4567-8123-%012d', $sequence),
            'order_id' => sprintf('1a78e313-1234-4567-9123-%012d', $sequence),
            'cents' => 14999,
            'currency' => $currency,
            'status' => 'captured',
            'aggregate_version' => 2,
            'version' => 1,
            'occurred_at' => $timestamp,
        ]);
    }
}
