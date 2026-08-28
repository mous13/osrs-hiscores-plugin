<?php

declare(strict_types=1);

namespace PluginTests\Fixture;

class HiscoresFixture
{
    private const SKILLS = [
        'Overall', 'Attack', 'Defence', 'Strength', 'Hitpoints', 'Ranged', 'Prayer', 'Magic',
        'Cooking', 'Woodcutting', 'Fletching', 'Fishing', 'Firemaking', 'Crafting', 'Smithing',
        'Mining', 'Herblore', 'Agility', 'Thieving', 'Slayer', 'Farming', 'Runecraft',
        'Hunter', 'Construction', 'Sailing',
    ];

    public static function create(string $name, array $levelOverrides = [], array $xpOverrides = []): array
    {
        $skills = [];
        $total = 0;
        foreach (self::SKILLS as $id => $skillName) {
            $level = $levelOverrides[$skillName] ?? 50;
            if ($id > 0) {
                $total += $level;
            }
            $xp = $xpOverrides[$skillName] ?? 101333;
            $skills[] = ['id' => $id, 'name' => $skillName, 'rank' => 1000 + $id, 'level' => $level, 'xp' => $xp];
        }
        $skills[0]['level'] = $total;

        return [
            'name' => $name,
            'skills' => $skills,
            'activities' => [
                ['id' => 0, 'name' => 'League Points', 'rank' => -1, 'score' => -1],
                ['id' => 100, 'name' => 'Zulrah', 'rank' => 5000, 'score' => 250],
            ],
        ];
    }
}
