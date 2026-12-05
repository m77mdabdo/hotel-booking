<?php

declare(strict_types=1);

namespace Tests\Unit\Booking;

use App\Modules\Booking\Domain\BookingReference;
use App\Modules\Booking\Domain\BookingStatus;
use PHPUnit\Framework\TestCase;

final class BookingStatusTest extends TestCase
{
    public function testLifecycleTransitions(): void
    {
        self::assertTrue(BookingStatus::Pending->canTransitionTo(BookingStatus::Confirmed));
        self::assertTrue(BookingStatus::Confirmed->canTransitionTo(BookingStatus::CheckedIn));
        self::assertTrue(BookingStatus::CheckedIn->canTransitionTo(BookingStatus::CheckedOut));

        self::assertFalse(BookingStatus::Pending->canTransitionTo(BookingStatus::CheckedIn));
        self::assertFalse(BookingStatus::CheckedIn->canTransitionTo(BookingStatus::Cancelled));
        self::assertFalse(BookingStatus::Cancelled->canTransitionTo(BookingStatus::Confirmed));
    }

    public function testFinalStatusesHaveNoWayOut(): void
    {
        foreach ([BookingStatus::CheckedOut, BookingStatus::Cancelled, BookingStatus::Expired, BookingStatus::NoShow] as $status) {
            self::assertTrue($status->isFinal(), $status->value);
            self::assertFalse($status->holdsInventory(), $status->value);
        }
    }

    public function testReferencesAreReadableAndValidated(): void
    {
        $seen = [];
        for ($i = 0; $i < 200; $i++) {
            $ref = BookingReference::generate();
            self::assertTrue(BookingReference::isValid($ref));
            self::assertDoesNotMatchRegularExpression('/[01OI]/', substr($ref, 2));
            $seen[$ref] = true;
        }
        self::assertCount(200, $seen);
        self::assertFalse(BookingReference::isValid("NZ1234567'"));
    }
}
