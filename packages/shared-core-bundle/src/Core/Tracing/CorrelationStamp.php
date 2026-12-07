<?php
declare(strict_types=1);

namespace BroWorld\Core\Tracing;

use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Stamp\StampInterface;

final readonly class CorrelationStamp implements StampInterface
{
    public function __construct(public string $id)
    {
        if (!Uuid::isValid($id)) {
            throw new \InvalidArgumentException('Invalid correlation UUID');
        }
    }
}
