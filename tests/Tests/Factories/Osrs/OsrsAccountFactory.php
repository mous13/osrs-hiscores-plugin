<?php

declare(strict_types=1);

namespace PluginTests\Tests\Factories\Osrs;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Entity\OsrsAccount;
use Tests\Tests\Factories\Core\UserFactory;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<OsrsAccount>
 */
class OsrsAccountFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return OsrsAccount::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'user' => UserFactory::new(),
            'username' => self::faker()->unique()->regexify('[A-Za-z0-9]{4,12}'),
            'gameMode' => GameMode::Main,
            'main' => true,
            'verified' => true,
        ];
    }
}
