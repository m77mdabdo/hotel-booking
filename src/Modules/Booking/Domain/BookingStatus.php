<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

/** Booking lifecycle — the only place transitions are defined (docs/01-system-design.md §6.1). */
enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case NoShow = 'no_show';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled, self::Expired],
            self::Confirmed => [self::CheckedIn, self::Cancelled, self::NoShow],
            self::CheckedIn => [self::CheckedOut],
            self::CheckedOut, self::Cancelled, self::Expired, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /** Statuses whose nights stay locked in room_nights. */
    public function holdsInventory(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::CheckedIn], true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting payment',
            self::Confirmed => 'Confirmed',
            self::CheckedIn => 'Checked in',
            self::CheckedOut => 'Checked out',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
            self::NoShow => 'No-show',
        };
    }

    /** Label for the action button that moves a booking into this status. */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirm',
            self::CheckedIn => 'Check in',
            self::CheckedOut => 'Check out',
            self::Cancelled => 'Cancel booking',
            self::NoShow => 'Mark no-show',
            default => $this->label(),
        };
    }
}
