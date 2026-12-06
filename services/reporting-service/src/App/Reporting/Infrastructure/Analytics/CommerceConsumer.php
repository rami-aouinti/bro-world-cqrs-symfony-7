<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Analytics;

use App\Shared\Contract\Reporting\CommerceReported;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'reporting_orders')]
#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'reporting_billing')]
final readonly class CommerceConsumer
{
    public function __construct(private Connection $db) {}

    public function __invoke(CommerceReported $event): void
    {
        $utc = new \DateTimeZone('UTC');
        $date = preg_match('/^[0-9-]{10} [0-9:]{8}\.[0-9]{6}$/D', $event->occurredAt) === 1
            ? \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.u', $event->occurredAt, $utc)
            : false;
        if (!in_array($event->type, [CommerceReported::ORDER, CommerceReported::INVOICE, CommerceReported::CREDIT], true)
            || !Uuid::isValid($event->id) || $event->amountMinor < 0
            || preg_match('/^[A-Z]{3}$/D', $event->currency) !== 1
            || $date === false || $date->format('Y-m-d H:i:s.u') !== $event->occurredAt
            || ($event->country !== null && preg_match('/^[A-Z]{2}$/D', $event->country) !== 1)
            || !array_is_list($event->lines) || count($event->lines) > 10
            || ($event->type !== CommerceReported::ORDER && ($event->country !== null || $event->lines !== []))) {
            throw new UnrecoverableMessageHandlingException('Invalid commerce reporting event.');
        }

        $lines = [];
        foreach ($event->lines as $line) {
            if (!is_array($line) || !is_string($line['productId'] ?? null) || !Uuid::isValid($line['productId'])
                || !is_int($line['units'] ?? null) || $line['units'] < 1 || $line['units'] > 99) {
                throw new UnrecoverableMessageHandlingException('Invalid commerce reporting line.');
            }
            $brand = $line['brandId'] ?? null;
            $categories = $line['categoryIds'] ?? [];
            if (($brand !== null && (!is_string($brand) || !Uuid::isValid($brand)))
                || !is_array($categories) || !array_is_list($categories)
                || array_filter($categories, static fn (mixed $id): bool => !is_string($id) || !Uuid::isValid($id))) {
                throw new UnrecoverableMessageHandlingException('Invalid reporting taxonomy.');
            }
            $categories = array_values(array_unique(array_map(strtolower(...), $categories)));
            sort($categories);
            $lines[] = [
                'productId' => strtolower($line['productId']),
                'units' => $line['units'],
                'brandId' => $brand === null ? null : strtolower($brand),
                'categoryIds' => $categories,
            ];
            if (isset($line['pricing'])) {
                $price=$line['pricing'];
                if(!is_array($price)||!is_int($price['baseMinor']??null)||!is_int($price['chargedMinor']??null)||$price['chargedMinor']<0||$price['baseMinor']<$price['chargedMinor']||$price['baseMinor']>1000000000000||(($price['promotionId']??null)!==null&&(!is_string($price['promotionId'])||!Uuid::isValid($price['promotionId']))))throw new UnrecoverableMessageHandlingException('Invalid reporting line pricing.');
                $lines[array_key_last($lines)]['pricing']=['baseMinor'=>$price['baseMinor'],'chargedMinor'=>$price['chargedMinor'],'promotionId'=>$price['promotionId']??null];
            }
        }

        $fact = [
            'type' => $event->type,
            'id' => strtolower($event->id),
            'day_utc' => $date->format('Y-m-d'),
            'currency' => $event->currency,
            'amount_minor' => $event->amountMinor,
            'country' => $event->country,
            'line_items' => json_encode($lines, JSON_THROW_ON_ERROR),
        ];
        $fingerprint = hash('sha256', json_encode([$event->occurredAt, $fact], JSON_THROW_ON_ERROR));
        try {
            $this->db->insert('reporting_commerce_fact', $fact + ['fingerprint' => $fingerprint]);
        } catch (UniqueConstraintViolationException) {
            $stored = $this->db->fetchOne(
                'SELECT fingerprint FROM reporting_commerce_fact WHERE type = ? AND id = ?',
                [$fact['type'], $fact['id']],
            );
            if ($stored !== $fingerprint) {
                throw new UnrecoverableMessageHandlingException('Conflicting commerce reporting fact.');
            }
        }
    }
}
