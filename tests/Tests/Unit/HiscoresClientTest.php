<?php

declare(strict_types=1);

namespace PluginTests\Tests\Unit;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\HiscoresUnavailableException;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\PlayerNotFoundException;
use Citadel\OsrsHiscoresPlugin\Hiscores\HiscoresClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class HiscoresClientTest extends TestCase
{
    public function testFetchReturnsParsedHiscores(): void
    {
        $payload = ['name' => 'Lynx Titan', 'skills' => [], 'activities' => []];
        $http = new MockHttpClient(function (string $method, string $url) use ($payload) {
            self::assertSame('GET', $method);
            self::assertStringContainsString('m=hiscore_oldschool_ironman/index_lite.json', $url);
            self::assertStringContainsString('player=lynx%20titan', $url);
            return new MockResponse(json_encode($payload), ['response_headers' => ['content-type' => 'application/json']]);
        });

        $result = (new HiscoresClient($http))->fetch('lynx titan', GameMode::Ironman);
        self::assertSame('Lynx Titan', $result['name']);
    }

    public function testFetchThrowsPlayerNotFoundOn404(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['http_code' => 404]));

        $this->expectException(PlayerNotFoundException::class);
        (new HiscoresClient($http))->fetch('ghost', GameMode::Main);
    }

    public function testFetchThrowsUnavailableOnServerError(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['http_code' => 503]));

        $this->expectException(HiscoresUnavailableException::class);
        (new HiscoresClient($http))->fetch('anyone', GameMode::Main);
    }
}
