<?php

declare(strict_types=1);

namespace PluginTests\Fake;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\HiscoresUnavailableException;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\PlayerNotFoundException;
use Citadel\OsrsHiscoresPlugin\Hiscores\HiscoresClient;
use Citadel\OsrsHiscoresPlugin\Hiscores\RsnNormalizer;
use PluginTests\Fixture\HiscoresFixture;

class FakeHiscoresClient extends HiscoresClient
{
    public static array $xpOverrides = [];
    public static array $modes = [];

    public function __construct()
    {
    }

    public function fetch(string $rsn, GameMode $gameMode): array
    {
        $normalized = RsnNormalizer::normalize($rsn);
        if ($normalized === 'ghost') {
            throw new PlayerNotFoundException($rsn);
        }
        if ($normalized === 'downtime') {
            throw new HiscoresUnavailableException();
        }
        if (!$this->isOnBoard(self::$modes[$normalized] ?? GameMode::Main, $gameMode)) {
            throw new PlayerNotFoundException($rsn);
        }
        return HiscoresFixture::create($rsn, [], self::$xpOverrides[$normalized] ?? []);
    }

    private function isOnBoard(GameMode $actual, GameMode $board): bool
    {
        return match ($board) {
            GameMode::Main => true,
            GameMode::Ironman => $actual !== GameMode::Main,
            GameMode::HardcoreIronman => $actual === GameMode::HardcoreIronman,
            GameMode::UltimateIronman => $actual === GameMode::UltimateIronman,
        };
    }
}
