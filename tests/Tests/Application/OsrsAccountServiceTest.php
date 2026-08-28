<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\PlayerNotFoundException;
use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use Citadel\OsrsHiscoresPlugin\Service\Exception\AccountAlreadyLinkedException;
use Citadel\OsrsHiscoresPlugin\Service\OsrsAccountService;
use PluginTests\Fake\FakeHiscoresClient;
use DateTimeImmutable;
use Tests\Tests\Factories\Core\UserFactory;

class OsrsAccountServiceTest extends OsrsWebTestCase
{
    private OsrsAccountService $service;
    private OsrsAccountRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = self::getContainer()->get(OsrsAccountService::class);
        $this->repository = self::getContainer()->get(OsrsAccountRepository::class);
    }

    public function testLinkFirstAccountBecomesMain(): void
    {
        $account = $this->service->link($this->user, 'Lynx Titan');

        self::assertTrue($account->isMain());
        self::assertSame('lynx titan', $account->getNormalizedUsername());
        self::assertNotNull($account->getHiscores());
        self::assertNotNull($account->getFetchedAt());
    }

    public function testLinkDetectsGameMode(): void
    {
        FakeHiscoresClient::$modes['iron acc'] = GameMode::HardcoreIronman;

        $account = $this->service->link($this->user, 'Iron Acc');

        self::assertSame(GameMode::HardcoreIronman, $account->getGameMode());
    }

    public function testSecondAccountIsNotMain(): void
    {
        $this->service->link($this->user, 'First Acc');
        $second = $this->service->link($this->user, 'Second Acc');

        self::assertFalse($second->isMain());
    }

    public function testLinkClaimedRsnThrows(): void
    {
        $other = UserFactory::createOne();
        $this->service->link($other, 'Lynx_Titan');

        $this->expectException(AccountAlreadyLinkedException::class);
        $this->service->link($this->user, 'lynx titan');
    }

    public function testLinkUnknownPlayerThrows(): void
    {
        $this->expectException(PlayerNotFoundException::class);
        $this->service->link($this->user, 'Ghost');
    }

    public function testSetMainSwaps(): void
    {
        $first = $this->service->link($this->user, 'First Acc');
        $second = $this->service->link($this->user, 'Second Acc');

        $this->service->setMain($second);

        self::assertTrue($second->isMain());
        self::assertFalse($first->isMain());
    }

    public function testUnlinkMainPromotesOldestRemaining(): void
    {
        $first = $this->service->link($this->user, 'First Acc');
        $second = $this->service->link($this->user, 'Second Acc');

        $this->service->unlink($first);

        self::assertTrue($second->isMain());
        self::assertNull($this->repository->findByNormalizedUsername('first acc'));
    }

    public function testRefreshCooldown(): void
    {
        $account = $this->service->link($this->user, 'Lynx Titan');
        self::assertFalse($this->service->canRefresh($account));

        $account->setFetchedAt(new DateTimeImmutable('-10 minutes'));
        self::assertTrue($this->service->canRefresh($account));

        $this->service->refresh($account);
        self::assertFalse($this->service->canRefresh($account));
    }

    protected function tearDown(): void
    {
        FakeHiscoresClient::$modes = [];
        parent::tearDown();
    }
}
