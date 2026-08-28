<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use Citadel\OsrsHiscoresPlugin\Service\AccountVerificationService;
use Citadel\OsrsHiscoresPlugin\Service\Exception\AccountAlreadyLinkedException;
use Citadel\OsrsHiscoresPlugin\Service\OsrsAccountService;
use DateTimeImmutable;
use PluginTests\Fake\FakeHiscoresClient;
use Tests\Tests\Factories\Core\UserFactory;

class AccountVerificationTest extends OsrsWebTestCase
{
    private AccountVerificationService $verificationService;
    private OsrsAccountService $accountService;
    private OsrsAccountRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        FakeHiscoresClient::$xpOverrides = [];
        $this->verificationService = self::getContainer()->get(AccountVerificationService::class);
        $this->accountService = self::getContainer()->get(OsrsAccountService::class);
        $this->repository = self::getContainer()->get(OsrsAccountRepository::class);
    }

    public function testLinkIssuesChallenge(): void
    {
        $account = $this->accountService->link($this->user, 'Fresh Acc', GameMode::Main);

        self::assertFalse($account->isVerified());
        self::assertNotNull($account->getChallengeSkill());
        self::assertNotSame('Overall', $account->getChallengeSkill());
        self::assertSame(101333, $account->getChallengeXp());
        self::assertTrue($account->hasActiveChallenge());
    }

    public function testVerifySucceedsAfterXpGain(): void
    {
        $account = $this->accountService->link($this->user, 'Gainer', GameMode::Main);
        $skill = $account->getChallengeSkill();

        FakeHiscoresClient::$xpOverrides['gainer'] = [$skill => 250000];

        self::assertTrue($this->verificationService->verify($account));
        self::assertTrue($account->isVerified());
        self::assertNull($account->getChallengeSkill());
        self::assertNull($account->getChallengeXp());
        self::assertNull($account->getChallengeExpiresAt());
    }

    public function testVerifyFailsWithoutXpGain(): void
    {
        $account = $this->accountService->link($this->user, 'Idler', GameMode::Main);

        self::assertFalse($this->verificationService->verify($account));
        self::assertFalse($account->isVerified());
        self::assertTrue($account->hasActiveChallenge());
    }

    public function testExpiredUnverifiedClaimIsDisplaced(): void
    {
        $squatter = UserFactory::createOne();
        $stale = $this->accountService->link($squatter, 'Contested', GameMode::Main);
        $stale->setChallengeExpiresAt(new DateTimeImmutable('-1 hour'));
        $this->repository->save($stale);

        $account = $this->accountService->link($this->user, 'Contested', GameMode::Main);

        self::assertSame($this->user->getId(), $account->getUser()->getId());
        self::assertSame(
            $account->getId(),
            $this->repository->findByNormalizedUsername('contested')?->getId(),
        );
    }

    public function testActiveUnverifiedClaimIsProtected(): void
    {
        $holder = UserFactory::createOne();
        $this->accountService->link($holder, 'Pending', GameMode::Main);

        $this->expectException(AccountAlreadyLinkedException::class);
        $this->accountService->link($this->user, 'Pending', GameMode::Main);
    }

    public function testVerifiedClaimIsPermanent(): void
    {
        $owner = UserFactory::createOne();
        $verified = $this->accountService->link($owner, 'Owned', GameMode::Main);
        $verified->setVerified(true);
        $verified->setChallengeSkill(null);
        $verified->setChallengeXp(null);
        $verified->setChallengeExpiresAt(null);
        $this->repository->save($verified);

        $this->expectException(AccountAlreadyLinkedException::class);
        $this->accountService->link($this->user, 'Owned', GameMode::Main);
    }

    public function testNoChallengePossibleWhenAllSkillsMaxed(): void
    {
        $account = $this->accountService->link($this->user, 'Maxed Out', GameMode::Main);
        $hiscores = $account->getHiscores();
        foreach ($hiscores['skills'] as $i => $skill) {
            $hiscores['skills'][$i]['xp'] = 200000000;
        }
        $account->setHiscores($hiscores);

        self::assertFalse($this->verificationService->issueChallenge($account));
        self::assertNull($account->getChallengeSkill());
        self::assertNull($account->getChallengeExpiresAt());
    }

    public function testVerifyActionOnAccountsPage(): void
    {
        $account = $this->accountService->link($this->user, 'Page Acc', GameMode::Main);
        FakeHiscoresClient::$xpOverrides['page acc'] = [$account->getChallengeSkill() => 999999];

        $crawler = $this->client->request('GET', '/osrs/accounts');
        self::assertSelectorTextContains('body', $account->getChallengeSkill());

        $form = $crawler->filter('form[action$="/verify"]')->form();
        $this->client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertTrue($this->repository->findByNormalizedUsername('page acc')->isVerified());
    }

    public function testNewChallengeActionAfterExpiry(): void
    {
        $account = $this->accountService->link($this->user, 'Retry Acc', GameMode::Main);
        $account->setChallengeExpiresAt(new DateTimeImmutable('-1 hour'));
        $this->repository->save($account);

        $crawler = $this->client->request('GET', '/osrs/accounts');
        $form = $crawler->filter('form[action$="/challenge"]')->form();
        $this->client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertTrue($this->repository->findByNormalizedUsername('retry acc')->hasActiveChallenge());
    }

    public function testUnverifiedAccountHiddenFromProfile(): void
    {
        $this->accountService->link($this->user, 'Hidden Acc', GameMode::Main);

        $this->client->request('GET', '/profile/' . $this->user->getUsername());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('.osrs-hiscores-panel', 'Hidden Acc');
        self::assertSelectorExists('.osrs-hiscores-panel a[href$="/osrs/accounts"]');
        self::assertSelectorNotExists('.osrs-header-stats');
    }

    public function testVerifiedAccountShownOnProfile(): void
    {
        $account = $this->accountService->link($this->user, 'Shown Acc', GameMode::Main);
        FakeHiscoresClient::$xpOverrides['shown acc'] = [$account->getChallengeSkill() => 500000];
        $this->verificationService->verify($account);

        $this->client->request('GET', '/profile/' . $this->user->getUsername());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.osrs-hiscores-panel', 'Shown Acc');
        self::assertSelectorTextContains('.osrs-header-stats', 'Shown Acc');
    }

    protected function tearDown(): void
    {
        FakeHiscoresClient::$xpOverrides = [];
        parent::tearDown();
    }
}
