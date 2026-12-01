<?php

namespace App\Tests\Twig;

use App\Twig\PolishDateExtension;
use PHPUnit\Framework\TestCase;

class PolishDateExtensionTest extends TestCase
{
    public function testFormatsSupportedPolishDateStyles(): void
    {
        $extension = new PolishDateExtension();
        $date = new \DateTimeImmutable('2026-11-24');

        self::assertSame('wtorek, 24 listopada 2026', $extension->format($date));
        self::assertSame('Listopad 2026', $extension->format($date, 'month_year'));
        self::assertSame('24 listopada', $extension->format($date, 'day_month'));
    }
}
