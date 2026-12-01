<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Event\ReadModel;

use App\Shared\Domain\Repository\EventRepositoryInterface;
use App\Shared\Infrastructure\Persistence\ReadModel\Repository\ElasticSearchRepository;
use Broadway\Domain\DomainMessage;

final class ElasticSearchEventRepository extends ElasticSearchRepository implements EventRepositoryInterface
{
    private const INDEX = 'events';

    protected function index(): string
    {
        return self::INDEX;
    }

    public function store(DomainMessage $message): void
    {
        $payload = $message->getPayload()->serialize();
        if (isset($payload['credentials']['password'])) { unset($payload['credentials']['password']); }
        $document = [
            'id' => $message->getId() . ':' . $message->getPlayhead(),
            'type' => $message->getType(),
            'payload' => $payload,
            'aggregate_id' => $message->getId(),
            'playhead' => $message->getPlayhead(),
            'occurred_on' => $message->getRecordedOn()->toString(),
        ];

        $this->add($document);
    }
}
