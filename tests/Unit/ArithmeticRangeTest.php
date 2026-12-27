<?php

namespace Tests\Unit;

use App\Services\Quality\TextSignals;
use PHPUnit\Framework\TestCase;

final class ArithmeticRangeTest extends TestCase
{
    public function test_range_checks_both_corresponding_endpoints(): void
    {
        $prefix = 'Rentang = 60 − 1,2 sampai 60 + 1,2 = ';
        $ok = TextSignals::arithmetic($prefix.'58,8 °C sampai 61,2 °C.');
        self::assertSame(2, $ok['checked']);
        self::assertSame([], $ok['wrong']);
        self::assertSame(['60 − 1,2 = 58,7'], TextSignals::arithmetic($prefix.'58,7 °C sampai 61,2 °C.')['wrong']);
        self::assertSame(['60 + 1,2 = 61,1'], TextSignals::arithmetic($prefix.'58,8 °C sampai 61,1 °C.')['wrong']);
        self::assertSame(['60 + 1,2 = 58,8'], TextSignals::arithmetic('60 + 1,2 = 58,8')['wrong']);
    }
}
