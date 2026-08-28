<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use PluginTests\Tests\Factories\Osrs\OsrsAccountFactory;

class AccountControllerTest extends OsrsWebTestCase
{
    public function testLinkAccount(): void
    {
        $this->client->request('GET', '/osrs/accounts');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Link account', [
            'link_account[username]' => 'Lynx Titan',
            'link_account[gameMode]' => 'main',
        ]);
        self::assertResponseIsSuccessful();

        $repository = self::getContainer()->get(OsrsAccountRepository::class);
        $account = $repository->findByNormalizedUsername('lynx titan');
        self::assertNotNull($account);
        self::assertTrue($account->isMain());
        self::assertSelectorTextContains('body', 'Lynx Titan');
    }

    public function testLinkUnknownPlayerShowsError(): void
    {
        $this->client->request('GET', '/osrs/accounts');
        $this->client->submitForm('Link account', [
            'link_account[username]' => 'Ghost',
            'link_account[gameMode]' => 'main',
        ]);

        self::assertResponseIsSuccessful();
        self::assertNull(
            self::getContainer()->get(OsrsAccountRepository::class)->findByNormalizedUsername('ghost'),
        );
    }

    public function testUnlinkOwnAccount(): void
    {
        OsrsAccountFactory::createOne(['user' => $this->user, 'username' => 'ToRemove']);

        $crawler = $this->client->request('GET', '/osrs/accounts');
        $form = $crawler->filter('form[action$="/unlink"]')->form();
        $this->client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertNull(
            self::getContainer()->get(OsrsAccountRepository::class)->findByNormalizedUsername('toremove'),
        );
    }

    public function testCannotActOnForeignAccount(): void
    {
        $foreign = OsrsAccountFactory::createOne(['username' => 'NotMine']);

        $this->client->request('POST', '/osrs/accounts/' . $foreign->getId() . '/unlink');
        self::assertResponseStatusCodeSame(403);
    }

    public function testRequiresLogin(): void
    {
        self::ensureKernelShutdown();
        $client = static::createClient();
        $client->request('GET', '/osrs/accounts');
        self::assertResponseRedirects();
    }
}
