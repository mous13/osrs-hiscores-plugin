<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

class SmokeTest extends OsrsWebTestCase
{
    public function testForumLoads(): void
    {
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }
}
