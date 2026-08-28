<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Hiscores;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\PlayerNotFoundException;

class GameModeDetector
{
    public function __construct(private readonly HiscoresClient $hiscoresClient)
    {
    }

    public function detect(string $rsn): GameModeDetection
    {
        try {
            $ironman = $this->hiscoresClient->fetch($rsn, GameMode::Ironman);
        } catch (PlayerNotFoundException) {
            return new GameModeDetection(GameMode::Main, $this->hiscoresClient->fetch($rsn, GameMode::Main));
        }

        $ironmanXp = $this->getOverallXp($ironman);

        try {
            $main = $this->hiscoresClient->fetch($rsn, GameMode::Main);
            if ($this->getOverallXp($main) > $ironmanXp) {
                return new GameModeDetection(GameMode::Main, $main);
            }
        } catch (PlayerNotFoundException) {
        }

        try {
            $ultimate = $this->hiscoresClient->fetch($rsn, GameMode::UltimateIronman);
            if ($this->getOverallXp($ultimate) >= $ironmanXp) {
                return new GameModeDetection(GameMode::UltimateIronman, $ultimate);
            }
        } catch (PlayerNotFoundException) {
        }

        try {
            $hardcore = $this->hiscoresClient->fetch($rsn, GameMode::HardcoreIronman);
            if ($this->getOverallXp($hardcore) >= $ironmanXp) {
                return new GameModeDetection(GameMode::HardcoreIronman, $hardcore);
            }
        } catch (PlayerNotFoundException) {
        }

        return new GameModeDetection(GameMode::Ironman, $ironman);
    }

    private function getOverallXp(array $hiscores): int
    {
        foreach ($hiscores['skills'] ?? [] as $skill) {
            if (($skill['id'] ?? null) === 0) {
                return (int)($skill['xp'] ?? 0);
            }
        }
        return 0;
    }
}
