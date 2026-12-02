<?php

declare(strict_types=1);

namespace App\Billing\Application\CreditNote;

use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class IssueCreditNoteHandler implements CommandHandlerInterface
{
    public function __construct(private CreditNoteWriter $writer)
    {
    }

    public function __invoke(IssueCreditNote $command): void
    {
        $this->writer->issue($command);
    }
}
