<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use PluginTests\Fixture\HiscoresFixture;
use PluginTests\Tests\Factories\Osrs\OsrsAccountFactory;
use Tests\Tests\Factories\Core\UserFactory;

class OsrsAccountRepositoryTest extends OsrsWebTestCase
{
    public function testFindByUserOrdersMainFirst(): void
    {
        $user = UserFactory::createOne();
        $alt = OsrsAccountFactory::createOne(['user' => $user, 'username' => 'AltAcc', 'main' => false]);
        $main = OsrsAccountFactory::createOne(['user' => $user, 'username' => 'MainAcc', 'main' => true]);

        $repository = self::getContainer()->get(OsrsAccountRepository::class);

        $accounts = $repository->findByUser($user);
        self::assertSame('MainAcc', $accounts[0]->getUsername());
        self::assertCount(2, $accounts);
        self::assertSame($main->getId(), $repository->findMainByUser($user)?->getId());
        self::assertSame($alt->getId(), $repository->findByNormalizedUsername('altacc')?->getId());
    }

    public function testSnapshotDerivedValues(): void
    {
        $account = OsrsAccountFactory::createOne([
            'username' => 'Stat Guy',
            'hiscores' => HiscoresFixture::create('Stat Guy', ['Attack' => 99, 'Strength' => 99]),
        ]);

        self::assertSame('stat guy', $account->getNormalizedUsername());
        self::assertNotNull($account->getTotalLevel());
        self::assertGreaterThan(3, $account->getCombatLevel());
        self::assertCount(1, $account->getRankedActivities());
    }

    public function testNoSnapshotReturnsNulls(): void
    {
        $account = OsrsAccountFactory::createOne(['hiscores' => null]);

        self::assertNull($account->getTotalLevel());
        self::assertNull($account->getCombatLevel());
        self::assertSame([], $account->getSkills());
    }
}
