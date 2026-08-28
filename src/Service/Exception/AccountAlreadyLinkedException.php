<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Service\Exception;

use RuntimeException;

class AccountAlreadyLinkedException extends RuntimeException
{
    public function __construct(string $rsn)
    {
        parent::__construct("The account \"$rsn\" is already linked to a forum user.");
    }
}
