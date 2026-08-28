<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Hiscores;

class RsnNormalizer
{
    public static function normalize(string $rsn): string
    {
        $rsn = strtolower($rsn);
        $rsn = str_replace(['-', '_'], ' ', $rsn);
        $rsn = preg_replace('/\s+/', ' ', $rsn) ?? $rsn;
        return trim($rsn);
    }
}
