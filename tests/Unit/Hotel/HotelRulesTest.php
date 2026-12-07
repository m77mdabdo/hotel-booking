<?php

declare(strict_types=1);

namespace Tests\Unit\Hotel;

use App\Core\Validation\ValidationException;
use App\Modules\Hotel\Application\InventoryManagement;
use App\Modules\Hotel\Application\Slugger;
use App\Modules\Hotel\Domain\StaffRole;
use PHPUnit\Framework\TestCase;

final class HotelRulesTest extends TestCase
{
    public function testRoleMatrixMatchesTheDesign(): void
    {
        self::assertTrue(StaffRole::Owner->can(StaffRole::MANAGE_STAFF));
        self::assertFalse(StaffRole::Manager->can(StaffRole::MANAGE_STAFF));
        self::assertTrue(StaffRole::Manager->can(StaffRole::MANAGE_INVENTORY));
        self::assertFalse(StaffRole::Receptionist->can(StaffRole::MANAGE_INVENTORY));
        self::assertFalse(StaffRole::Receptionist->can(StaffRole::EDIT_HOTEL));
        self::assertTrue(StaffRole::Receptionist->can(StaffRole::OPERATE_BOOKINGS));
        self::assertFalse(StaffRole::Owner->can('unknown-ability'));
    }

    public function testRoomNumberRangesAreExpanded(): void
    {
        self::assertSame(['101', '102', '103', '201', 'PH-1'], InventoryManagement::parseRoomNumbers('101-103, 201 PH-1, 102'));
    }

    public function testHugeOrInvalidRangesAreRejected(): void
    {
        foreach (['1-500', '10-5', "101; DROP TABLE rooms", ''] as $input) {
            try {
                InventoryManagement::parseRoomNumbers($input);
                self::fail("{$input} should be rejected");
            } catch (ValidationException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testSlugsAreUniqueAndAscii(): void
    {
        $taken = ['najd-courtyard-riyadh'];
        $slug = Slugger::unique('Najd Courtyard — Riyadh!', static fn (string $s) => in_array($s, $taken, true));

        self::assertSame('najd-courtyard-riyadh-2', $slug);
    }
}
