<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use PluginTests\Tests\Factories\Osrs\OsrsAccountFactory;
use PluginTests\Tests\Traits\UserTrait;

class AdminAccountsTest extends OsrsWebTestCase
{
    use UserTrait;

    public function testListRendersForAdmin(): void
    {
        OsrsAccountFactory::createOne(['username' => 'ListedAcc']);

        $this->client->request('GET', '/admin/osrs/accounts');
        self::assertResponseIsSuccessful();
    }

    public function testDeleteAccount(): void
    {
        $account = OsrsAccountFactory::createOne(['username' => 'DeleteMe']);

        $this->client->request('GET', '/admin/osrs/accounts/' . $account->getId() . '/delete?confirmed=1');

        self::assertResponseIsSuccessful();
        self::assertNull(
            self::getContainer()->get(OsrsAccountRepository::class)->findByNormalizedUsername('deleteme'),
        );
    }

    public function testAdminCanVerifyAccount(): void
    {
        $account = OsrsAccountFactory::createOne(['username' => 'NeedsCheck', 'verified' => false]);

        $this->client->request('GET', '/admin/osrs/accounts/' . $account->getId() . '/verify');

        self::assertResponseIsSuccessful();
        $verified = self::getContainer()->get(OsrsAccountRepository::class)->findByNormalizedUsername('needscheck');
        self::assertTrue($verified->isVerified());
        self::assertNull($verified->getChallengeSkill());
    }

    public function testForbiddenForRegularUser(): void
    {
        self::ensureKernelShutdown();
        $client = static::createClient();
        $client->loginUser($this->createUser('pleb', 'pleb@example.org'));

        $client->request('GET', '/admin/osrs/accounts');
        self::assertResponseStatusCodeSame(403);
    }
}
