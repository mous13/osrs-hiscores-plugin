<?php

declare(strict_types=1);

namespace PluginTests\Tests\Unit;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Hiscores\GameModeDetector;
use Citadel\OsrsHiscoresPlugin\Hiscores\HiscoresClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class GameModeDetectorTest extends TestCase
{
    public function testRegularAccount(): void
    {
        $detector = $this->detector(['main' => 1000]);

        $detection = $detector->detect('normie');

        self::assertSame(GameMode::Main, $detection->gameMode);
        self::assertSame(1000, $detection->hiscores['skills'][0]['xp']);
    }

    public function testIronman(): void
    {
        $detector = $this->detector(['main' => 1000, 'ironman' => 1000]);

        self::assertSame(GameMode::Ironman, $detector->detect('iron')->gameMode);
    }

    public function testHardcoreIronman(): void
    {
        $detector = $this->detector(['main' => 1000, 'ironman' => 1000, 'hardcore' => 1000]);

        self::assertSame(GameMode::HardcoreIronman, $detector->detect('hcim')->gameMode);
    }

    public function testDeadHardcoreIsIronman(): void
    {
        $detector = $this->detector(['main' => 5000, 'ironman' => 5000, 'hardcore' => 1000]);

        self::assertSame(GameMode::Ironman, $detector->detect('rip')->gameMode);
    }

    public function testUltimateIronman(): void
    {
        $detector = $this->detector(['main' => 1000, 'ironman' => 1000, 'ultimate' => 1000]);

        self::assertSame(GameMode::UltimateIronman, $detector->detect('uim')->gameMode);
    }

    public function testDeIronedAccountIsMain(): void
    {
        $detector = $this->detector(['main' => 9000, 'ironman' => 1000]);

        $detection = $detector->detect('quitter');

        self::assertSame(GameMode::Main, $detection->gameMode);
        self::assertSame(9000, $detection->hiscores['skills'][0]['xp']);
    }

    private function detector(array $boards): GameModeDetector
    {
        $http = new MockHttpClient(static function (string $method, string $url) use ($boards) {
            $board = match (true) {
                str_contains($url, 'hiscore_oldschool_hardcore_ironman') => 'hardcore',
                str_contains($url, 'hiscore_oldschool_ultimate') => 'ultimate',
                str_contains($url, 'hiscore_oldschool_ironman') => 'ironman',
                default => 'main',
            };
            if (!isset($boards[$board])) {
                return new MockResponse('', ['http_code' => 404]);
            }
            $payload = [
                'name' => 'x',
                'skills' => [['id' => 0, 'name' => 'Overall', 'rank' => 1, 'level' => 100, 'xp' => $boards[$board]]],
                'activities' => [],
            ];
            return new MockResponse(json_encode($payload), ['response_headers' => ['content-type' => 'application/json']]);
        });

        return new GameModeDetector(new HiscoresClient($http));
    }
}
