<?php

declare(strict_types=1);

namespace App\Billing\Application\CreditNote;

use App\Shared\Application\Command\CommandInterface;

final readonly class IssueCreditNote implements CommandInterface
{
    /** @param array<int, int> $amounts */
    public function __construct(public string $invoiceId, public string $id, public string $reason, public array $amounts, public ?ConfirmedRefund $refund = null)
    {
    }

    /** @param array<string, mixed> $input */
    public static function fromArray(string $invoiceId, string $id, array $input, ?ConfirmedRefund $refund = null): self
    {
        $reason = $input['reason'] ?? null;
        $lines = $input['lines'] ?? null;
        if (!is_string($reason) || trim($reason) === '' || strlen(trim($reason)) > 240
            || !is_array($lines) || !array_is_list($lines) || count($lines) < 1 || count($lines) > 200
        ) {
            throw new \InvalidArgumentException('A reason and 1 to 200 credit lines are required');
        }

        $amounts = [];
        foreach ($lines as $item) {
            if (!is_array($item)) {
                throw new \InvalidArgumentException("Invalid credit line");
            }
            $line = $item['line'] ?? null;
            $net = $item['net_minor'] ?? null;
            if (!is_int($line) || $line < 1 || $line > 200 || isset($amounts[$line])
                || !is_int($net) || $net < 1 || $net > 1000000000
            ) {
                throw new \InvalidArgumentException('Invalid or duplicate credit line');
            }
            $amounts[$line] = $net;
        }
        ksort($amounts);

        return new self(strtolower($invoiceId), strtolower($id), trim($reason), $amounts, $refund);
    }
}
