<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use PluginTests\Fixture\HiscoresFixture;
use PluginTests\Tests\Factories\Osrs\OsrsAccountFactory;
use Tests\Tests\Factories\Core\UserFactory;

class ProfileHiscoresTest extends OsrsWebTestCase
{
    public function testProfileShowsHiscoresPanel(): void
    {
        OsrsAccountFactory::createOne([
            'user' => $this->user,
            'username' => 'Lynx Titan',
            'hiscores' => HiscoresFixture::create('Lynx Titan', ['Attack' => 99]),
        ]);

        $this->client->request('GET', '/profile/' . $this->user->getUsername());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Lynx Titan');
        self::assertSelectorTextContains('body', 'Zulrah');
        self::assertSelectorExists('.osrs-hiscores-panel img[src$="/osrs/skill-icon/attack"]');
        self::assertSelectorExists('.osrs-hiscores-panel img[src$="/osrs/skill-icon/total"]');
        self::assertSelectorExists('.osrs-hiscores-panel img[src$="/osrs/skill-icon/combat"]');
        self::assertSelectorNotExists('.osrs-hiscores-panel .modal');
        self::assertSelectorExists('.osrs-hiscores-panel [data-tab-id$="-skills"], .osrs-hiscores-panel [data-tab-id^="osrs-skills-"]');
        self::assertSelectorExists('.osrs-hiscores-panel [data-tab-id^="osrs-activities-"]');
        self::assertSelectorExists('.osrs-hiscores-panel a[href$="/osrs/accounts"]');
    }

    public function testOwnProfileWithoutAccountsShowsLinkPrompt(): void
    {
        $this->client->request('GET', '/profile/' . $this->user->getUsername());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.osrs-hiscores-panel a[href$="/osrs/accounts"]');
    }

    public function testProfileWithoutAccountsShowsNoPanel(): void
    {
        $other = UserFactory::createOne();

        $this->client->request('GET', '/profile/' . $other->getUsername());

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.osrs-hiscores-panel');
    }

    public function testHeaderShowsMainAccountStats(): void
    {
        OsrsAccountFactory::createOne([
            'user' => $this->user,
            'username' => 'MainAcc',
            'hiscores' => HiscoresFixture::create('MainAcc'),
        ]);

        $this->client->request('GET', '/profile/' . $this->user->getUsername());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.osrs-header-stats', 'MainAcc');
    }

    public function testOwnHeaderShowsManageLink(): void
    {
        $this->client->request('GET', '/profile/' . $this->user->getUsername());

        self::assertSelectorExists('a[href$="/osrs/accounts"]');
    }
}
