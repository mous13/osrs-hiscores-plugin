<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use Citadel\OsrsHiscoresPlugin\Scheduler\RefreshHiscoresTask;
use DateTimeImmutable;
use PluginTests\Tests\Factories\Osrs\OsrsAccountFactory;

class RefreshHiscoresTaskTest extends OsrsWebTestCase
{
    public function testRefreshesAllAccountsAndSurvivesFailures(): void
    {
        $stale = OsrsAccountFactory::createOne([
            'username' => 'StaleAcc',
            'hiscores' => null,
            'fetchedAt' => new DateTimeImmutable('-1 day'),
        ]);
        $broken = OsrsAccountFactory::createOne([
            'user' => $stale->getUser(),
            'username' => 'Ghost',
            'main' => false,
        ]);

        $task = self::getContainer()->get(RefreshHiscoresTask::class);
        $task();

        self::assertNotNull($stale->getHiscores());
        self::assertGreaterThan(new DateTimeImmutable('-1 minute'), $stale->getFetchedAt());
        self::assertNull($broken->getHiscores());
    }
}
