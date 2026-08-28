<?php

declare(strict_types=1);

namespace PluginTests\Tests\Unit;

use Citadel\OsrsHiscoresPlugin\Hiscores\RsnNormalizer;
use PHPUnit\Framework\TestCase;

class RsnNormalizerTest extends TestCase
{
    public function testNormalize(): void
    {
        self::assertSame('lynx titan', RsnNormalizer::normalize('Lynx Titan'));
        self::assertSame('lynx titan', RsnNormalizer::normalize('  Lynx_Titan '));
        self::assertSame('lynx titan', RsnNormalizer::normalize('LYNX-TITAN'));
        self::assertSame('a b c', RsnNormalizer::normalize('a  b   c'));
        self::assertSame('zezima', RsnNormalizer::normalize('-Zezima-'));
        self::assertSame('zezima', RsnNormalizer::normalize('_Zezima_'));
    }
}
