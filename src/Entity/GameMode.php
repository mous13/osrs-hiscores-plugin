<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Entity;

enum GameMode: string
{
    case Main = 'main';
    case Ironman = 'ironman';
    case HardcoreIronman = 'hardcore_ironman';
    case UltimateIronman = 'ultimate_ironman';

    public function getHiscoresEndpoint(): string
    {
        return match ($this) {
            self::Main => 'hiscore_oldschool',
            self::Ironman => 'hiscore_oldschool_ironman',
            self::HardcoreIronman => 'hiscore_oldschool_hardcore_ironman',
            self::UltimateIronman => 'hiscore_oldschool_ultimate',
        };
    }

    public function getTranslationKey(): string
    {
        return 'osrs.game_mode.' . $this->value;
    }

    public function getIconSlug(): ?string
    {
        return match ($this) {
            self::Main => null,
            self::Ironman => 'ironman',
            self::HardcoreIronman => 'hardcore',
            self::UltimateIronman => 'ultimate',
        };
    }
}
