<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

interface ReturnWriteRepository
{
    public function create(RequestReturn $command): void;

    public function decide(DecideReturn $command): void;

    public function inspect(InspectReturn $command): void;
}
