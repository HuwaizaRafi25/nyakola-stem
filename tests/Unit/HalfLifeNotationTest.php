<?php

namespace Tests\Unit;

use App\Services\Quality\TextSignals;
use PHPUnit\Framework\TestCase;

final class HalfLifeNotationTest extends TestCase
{
    public function test_half_life_subscript_is_not_division(): void
    {
        foreach (['T_1/2 = 8 hari', 't_1/2 = 8 hari', 't / T_1/2 = 15 hari / 5 hari'] as $text) {
            self::assertSame(['checked' => 0, 'wrong' => []], TextSignals::arithmetic($text));
        }
    }

    public function test_real_division_in_same_text_is_checked(): void
    {
        $result = TextSignals::arithmetic('T_1/2 = 8 hari. Namun 1/2 = 8 dan 6/2 = 3.');
        self::assertSame(2, $result['checked']);
        self::assertSame(['1/2 = 8'], $result['wrong']);
    }
}
