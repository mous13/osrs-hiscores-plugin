<?php

declare(strict_types=1);

namespace PluginTests\Tests\Unit;

use Citadel\OsrsHiscoresPlugin\Hiscores\CombatLevelCalculator;
use PHPUnit\Framework\TestCase;

class CombatLevelCalculatorTest extends TestCase
{
    public function testMaxedAccountIs126(): void
    {
        self::assertSame(126, CombatLevelCalculator::calculate($this->skills([
            'Attack' => 99, 'Strength' => 99, 'Defence' => 99, 'Hitpoints' => 99,
            'Prayer' => 99, 'Ranged' => 99, 'Magic' => 99,
        ])));
    }

    public function testFreshAccountIs3(): void
    {
        self::assertSame(3, CombatLevelCalculator::calculate($this->skills([
            'Attack' => 1, 'Strength' => 1, 'Defence' => 1, 'Hitpoints' => 10,
            'Prayer' => 1, 'Ranged' => 1, 'Magic' => 1,
        ])));
    }

    public function testRangedTank(): void
    {
        self::assertSame(89, CombatLevelCalculator::calculate($this->skills([
            'Attack' => 1, 'Strength' => 1, 'Defence' => 70, 'Hitpoints' => 70,
            'Prayer' => 52, 'Ranged' => 99, 'Magic' => 1,
        ])));
    }

    public function testUnrankedSkillsDefaultToMinimums(): void
    {
        self::assertSame(3, CombatLevelCalculator::calculate([
            ['id' => 0, 'name' => 'Overall', 'rank' => -1, 'level' => 0, 'xp' => 0],
        ]));
    }

    private function skills(array $levels): array
    {
        $skills = [];
        $id = 1;
        foreach ($levels as $name => $level) {
            $skills[] = ['id' => $id++, 'name' => $name, 'rank' => 1, 'level' => $level, 'xp' => 0];
        }
        return $skills;
    }
}
