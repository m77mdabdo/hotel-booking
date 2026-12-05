<?php

declare(strict_types=1);

namespace Tests\Unit\Booking;

use App\Modules\Booking\Application\PricingCalculator;
use App\Modules\Booking\Domain\InvalidStay;
use App\Modules\Booking\Domain\Stay;
use PHPUnit\Framework\TestCase;

final class StayTest extends TestCase
{
    public function testNightsAreHalfOpenRange(): void
    {
        $stay = Stay::fromStrings('2026-03-30', '2026-04-02');

        self::assertSame(3, $stay->nights());
        self::assertSame(['2026-03-30', '2026-03-31', '2026-04-01'], $stay->nightDates());
    }

    public function testCheckOutMustBeAfterCheckIn(): void
    {
        $this->expectException(InvalidStay::class);
        Stay::fromStrings('2026-03-10', '2026-03-10');
    }

    public function testTryFromReturnsNullForGarbage(): void
    {
        self::assertNull(Stay::tryFrom('2026-13-01', '2026-13-02'));
        self::assertNull(Stay::tryFrom(null, '2026-03-02'));
        self::assertNull(Stay::tryFrom(['x'], '2026-03-02'));
    }

    public function testOverlapTreatsCheckoutDayAsFree(): void
    {
        $a = Stay::fromStrings('2026-03-10', '2026-03-12');

        self::assertFalse($a->overlaps(Stay::fromStrings('2026-03-12', '2026-03-14')));
        self::assertTrue($a->overlaps(Stay::fromStrings('2026-03-11', '2026-03-13')));
    }

    public function testPricingMultipliesNightlyRate(): void
    {
        $quote = (new PricingCalculator())->quote(65000, Stay::fromStrings('2026-03-10', '2026-03-13'), 'SAR');

        self::assertSame(65000, $quote['nightly']->amount);
        self::assertSame(195000, $quote['total']->amount);
    }
}
