<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Database\Migrator;
use App\Core\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testParsesDecimalsWithoutFloatErrors(): void
    {
        self::assertSame(45050, Money::fromDecimal('450.5')->amount);
        self::assertSame(30, Money::fromDecimal('0.30')->amount);
        self::assertSame(100000, Money::fromDecimal('1000')->amount);
    }

    public function testRejectsInvalidAmounts(): void
    {
        foreach (['-1', '1.234', 'abc', '', '1,000'] as $value) {
            try {
                Money::fromDecimal($value);
                self::fail("{$value} should be rejected");
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testArithmeticAndFormatting(): void
    {
        $nightly = new Money(65050, 'SAR');

        self::assertSame('SAR 1,951.50', $nightly->multiply(3)->format());
        self::assertSame('1951.50', $nightly->multiply(3)->toDecimal());
        self::assertSame('SAR 650', (new Money(65000))->format());
    }

    public function testMigrationFilesAreSplitIntoStatements(): void
    {
        $sql = "-- comment\nCREATE TABLE a (x INT);\n\nINSERT INTO a VALUES (1);\n";

        self::assertSame(['CREATE TABLE a (x INT)', 'INSERT INTO a VALUES (1)'], Migrator::splitStatements($sql));
    }
}
