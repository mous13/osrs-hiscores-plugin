<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SkillIconControllerTest extends WebTestCase
{
    public function testServesSkillIcon(): void
    {
        $client = static::createClient();
        $client->request('GET', '/osrs/skill-icon/attack');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'image/png');
        self::assertStringContainsString('max-age=31536000', (string)$client->getResponse()->headers->get('cache-control'));
    }

    public function testUnknownSkillReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET', '/osrs/skill-icon/sudoku');

        self::assertResponseStatusCodeSame(404);
    }
}
