<?php

declare(strict_types=1);

namespace PluginTests\Tests\Application;

use PluginTests\Fixture\HiscoresFixture;
use PluginTests\Tests\Factories\Osrs\OsrsAccountFactory;
use Tests\Tests\Factories\Forum\CommentFactory;
use Tests\Tests\Factories\Forum\TopicFactory;

class CommentSidebarTest extends OsrsWebTestCase
{
    public function testCommentAuthorShowsOsrsAccount(): void
    {
        OsrsAccountFactory::createOne([
            'user' => $this->user,
            'username' => 'PosterAcc',
            'hiscores' => HiscoresFixture::create('PosterAcc'),
        ]);

        $topic = TopicFactory::createOne();
        CommentFactory::createOne(['topic' => $topic, 'createdBy' => $this->user]);

        $this->client->request('GET', '/topic/' . $topic->getSlug());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.osrs-comment-stats', 'PosterAcc');
        self::assertSelectorExists('.osrs-comment-stats img[src$="/osrs/skill-icon/total"]');
    }
}
