<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

final readonly class SmsProviderAcceptance
{
    /** @param list<string> $references */
    public function __construct(public array $references)
    {
        if ($references === [] || !array_is_list($references) || count(array_unique($references)) !== count($references)) {
            throw new \InvalidArgumentException('Invalid provider acceptance references');
        }
        foreach ($references as $reference) {
            if (!is_string($reference) || !preg_match('/^[A-Za-z0-9._:-]{1,191}$/D', $reference)) {
                throw new \InvalidArgumentException('Invalid provider acceptance reference');
            }
        }
    }
}
