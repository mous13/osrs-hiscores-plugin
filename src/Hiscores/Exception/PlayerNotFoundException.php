<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Hiscores\Exception;

use RuntimeException;
use Throwable;

class PlayerNotFoundException extends RuntimeException
{
    public function __construct(string $rsn, ?Throwable $previous = null)
    {
        parent::__construct("Player \"$rsn\" was not found on the hiscores.", 0, $previous);
    }
}
