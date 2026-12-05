<?php

namespace App\Tests\Support;

use Symfony\Contracts\Service\ResetInterface;

/**
 * Stands in for the "services_resetter" service and counts its calls.
 */
final class ResetCounter implements ResetInterface
{
    public int $count = 0;

    public function reset(): void
    {
        ++$this->count;
    }
}
