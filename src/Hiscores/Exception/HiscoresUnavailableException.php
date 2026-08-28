<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Hiscores\Exception;

use RuntimeException;
use Throwable;

class HiscoresUnavailableException extends RuntimeException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('The OSRS hiscores are currently unavailable.', 0, $previous);
    }
}
