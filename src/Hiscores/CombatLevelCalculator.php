<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Hiscores;

class CombatLevelCalculator
{
    public static function calculate(array $skills): int
    {
        $levels = [];
        foreach ($skills as $skill) {
            if (isset($skill['name'])) {
                $levels[$skill['name']] = max(1, (int)($skill['level'] ?? 1));
            }
        }

        $defence = $levels['Defence'] ?? 1;
        $hitpoints = max(10, $levels['Hitpoints'] ?? 10);
        $prayer = $levels['Prayer'] ?? 1;
        $attack = $levels['Attack'] ?? 1;
        $strength = $levels['Strength'] ?? 1;
        $ranged = $levels['Ranged'] ?? 1;
        $magic = $levels['Magic'] ?? 1;

        $base = 0.25 * ($defence + $hitpoints + intdiv($prayer, 2));
        $melee = 0.325 * ($attack + $strength);
        $range = 0.325 * intdiv(3 * $ranged, 2);
        $mage = 0.325 * intdiv(3 * $magic, 2);

        return (int)floor($base + max($melee, $range, $mage));
    }
}
