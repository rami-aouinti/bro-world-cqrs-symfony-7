<?php
declare(strict_types=1);

namespace App\Catalog\Application\Worker;

/** Deterministic rejection of a job's input or configured business limits. */
final class PermanentJobFailure extends \RuntimeException
{
}
