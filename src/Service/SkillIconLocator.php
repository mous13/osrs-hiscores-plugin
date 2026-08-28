<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Service;

class SkillIconLocator
{
    public function getPath(string $skill): ?string
    {
        if (!preg_match('/^[a-z]+$/', $skill)) {
            return null;
        }

        $path = $this->getIconDir() . '/' . $skill . '.png';
        return is_file($path) ? $path : null;
    }

    /**
     * @return array<string>
     */
    public function getAvailableSkills(): array
    {
        $icons = glob($this->getIconDir() . '/*.png') ?: [];
        return array_map(static fn (string $icon) => basename($icon, '.png'), $icons);
    }

    private function getIconDir(): string
    {
        return dirname(__DIR__, 2) . '/public/skills';
    }
}
