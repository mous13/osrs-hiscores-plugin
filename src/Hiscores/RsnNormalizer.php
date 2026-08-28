<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Hiscores;

class RsnNormalizer
{
    public static function normalize(string $rsn): string
    {
        $rsn = strtolower(trim($rsn));
        $rsn = str_replace(['-', '_'], ' ', $rsn);
        return preg_replace('/\s+/', ' ', $rsn) ?? $rsn;
    }
}
