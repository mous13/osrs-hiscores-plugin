<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Hiscores;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;

class GameModeDetection
{
    public function __construct(
        public readonly GameMode $gameMode,
        public readonly array $hiscores,
    ) {
    }
}
