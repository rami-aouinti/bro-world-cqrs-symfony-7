<?php
declare(strict_types=1);

namespace App\Commerce;

final class DependencyFailure extends \RuntimeException
{
    public function __construct(public readonly int $httpStatus)
    {
        parent::__construct('Dependency HTTP '.$httpStatus);
    }
}
