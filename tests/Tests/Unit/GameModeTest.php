<?php

declare(strict_types=1);

namespace PluginTests\Tests\Unit;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use PHPUnit\Framework\TestCase;

class GameModeTest extends TestCase
{
    public function testHiscoresEndpoints(): void
    {
        self::assertSame('hiscore_oldschool', GameMode::Main->getHiscoresEndpoint());
        self::assertSame('hiscore_oldschool_ironman', GameMode::Ironman->getHiscoresEndpoint());
        self::assertSame('hiscore_oldschool_hardcore_ironman', GameMode::HardcoreIronman->getHiscoresEndpoint());
        self::assertSame('hiscore_oldschool_ultimate', GameMode::UltimateIronman->getHiscoresEndpoint());
    }

    public function testTranslationKeys(): void
    {
        self::assertSame('osrs.game_mode.main', GameMode::Main->getTranslationKey());
        self::assertSame('osrs.game_mode.hardcore_ironman', GameMode::HardcoreIronman->getTranslationKey());
    }
}
