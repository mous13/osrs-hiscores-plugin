<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Hiscores;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\HiscoresUnavailableException;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\PlayerNotFoundException;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class HiscoresClient
{
    private const BASE_URL = 'https://secure.runescape.com';

    public function __construct(private readonly HttpClientInterface $httpClient)
    {
    }

    public function fetch(string $rsn, GameMode $gameMode): array
    {
        try {
            return $this->httpClient
                ->request('GET', self::BASE_URL . '/m=' . $gameMode->getHiscoresEndpoint() . '/index_lite.json', [
                    'query' => ['player' => $rsn],
                    'timeout' => 10,
                ])
                ->toArray();
        } catch (ClientExceptionInterface $ex) {
            if ($ex->getResponse()->getStatusCode() === 404) {
                throw new PlayerNotFoundException($rsn, $ex);
            }
            throw new HiscoresUnavailableException($ex);
        } catch (ExceptionInterface $ex) {
            throw new HiscoresUnavailableException($ex);
        }
    }
}
