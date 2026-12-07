<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Support\FrozenClock;
use App\Core\Validation\ValidationException;
use App\Core\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    private Validator $validator;

    protected function setUp(): void
    {
        $this->validator = new Validator(new FrozenClock('2026-03-10 10:00:00'));
    }

    public function testReturnsOnlyDeclaredFieldsTrimmedAndCast(): void
    {
        $data = $this->validator->validate(
            ['name' => '  Sara  ', 'guests' => '3', 'is_admin' => '1'],
            ['name' => 'required|string|min:3', 'guests' => 'required|integer|between:1,5'],
        );

        self::assertSame(['name' => 'Sara', 'guests' => 3], $data); // is_admin is never mass-assigned
    }

    public function testCollectsFirstErrorPerFieldAndHidesPasswordsFromOldInput(): void
    {
        try {
            $this->validator->validate(
                ['email' => 'not-an-email', 'password' => 'short', 'password_confirmation' => 'other'],
                ['email' => 'required|email', 'password' => 'required|min:8|confirmed', 'name' => 'required'],
            );
            self::fail('Expected validation to fail');
        } catch (ValidationException $e) {
            self::assertSame('Email must be a valid email address.', $e->errors()['email']);
            self::assertStringContainsString('at least 8', $e->errors()['password']);
            self::assertSame('Name is required.', $e->errors()['name']);
            self::assertArrayNotHasKey('password', $e->oldInput());
            self::assertSame('not-an-email', $e->oldInput()['email']);
        }
    }

    public function testDateRulesCompareWithTodayAndOtherFields(): void
    {
        $rules = ['check_in' => 'required|date|after_or_equal:today', 'check_out' => 'required|date|after:check_in'];

        self::assertSame(
            ['check_in' => '2026-03-10', 'check_out' => '2026-03-11'],
            $this->validator->validate(['check_in' => '2026-03-10', 'check_out' => '2026-03-11'], $rules),
        );

        try {
            $this->validator->validate(['check_in' => '2026-03-09', 'check_out' => '2026-03-09'], $rules);
            self::fail('Expected date errors');
        } catch (ValidationException $e) {
            self::assertStringContainsString('on or after today', $e->errors()['check_in']);
            self::assertStringContainsString('after check in', $e->errors()['check_out']);
        }
    }

    public function testRejectsImpossibleCalendarDates(): void
    {
        $this->expectException(ValidationException::class);
        $this->validator->validate(['d' => '2026-02-30'], ['d' => 'required|date']);
    }

    public function testNullableFieldsBecomeNull(): void
    {
        self::assertSame(['phone' => null], $this->validator->validate(['phone' => ' '], ['phone' => 'nullable|string']));
    }

    public function testInRuleIsStrict(): void
    {
        $this->expectException(ValidationException::class);
        $this->validator->validate(['status' => 'deleted'], ['status' => 'required|in:active,pending']);
    }

    public function testRegexContainingAPipeWorksInArrayForm(): void
    {
        $rules = ['time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/']];

        self::assertSame(['time' => '23:15'], $this->validator->validate(['time' => '23:15'], $rules));
        $this->expectException(ValidationException::class);
        $this->validator->validate(['time' => '24:00'], $rules);
    }
}
