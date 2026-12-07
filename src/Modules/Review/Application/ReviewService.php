<?php

declare(strict_types=1);

namespace App\Modules\Review\Application;

use App\Core\Database\Connection;
use App\Core\Http\UrlGenerator;
use App\Core\Support\Clock;
use App\Core\Validation\ValidationException;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Hotel\Contracts\HotelDirectory;
use App\Modules\Notification\Contracts\Notifier;
use PDOException;

/**
 * Verified reviews: only the guest who completed the stay can review it, once, within 90 days.
 * The hotel's average is kept on the hotels row so listings never aggregate on the fly.
 */
final class ReviewService
{
    public const WINDOW_DAYS = 90;
    public const ASPECTS = ['cleanliness' => 'Cleanliness', 'service' => 'Service', 'location' => 'Location', 'value' => 'Value for money'];

    public function __construct(
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly BookingDetails $bookings,
        private readonly HotelDirectory $hotels,
        private readonly Notifier $notifier,
        private readonly UrlGenerator $url,
    ) {
    }

    public function canReview(Booking $booking, int $userId): bool
    {
        return $booking->userId === $userId
            && $booking->status === BookingStatus::CheckedOut
            && $booking->stay->checkOut >= $this->clock->now()->setTime(0, 0)->modify('-' . self::WINDOW_DAYS . ' days')
            && $this->forBooking($booking->id) === null;
    }

    /** @return array<string, mixed>|null */
    public function forBooking(int $bookingId): ?array
    {
        return $this->db->selectOne('SELECT * FROM reviews WHERE booking_id = ?', [$bookingId]);
    }

    /** @param array{rating: int, cleanliness: int, service: int, location: int, value: int, title: string, body: string} $data */
    public function submit(Booking $booking, int $userId, array $data): int
    {
        if (!$this->canReview($booking, $userId)) {
            throw ValidationException::withMessage('rating', 'This stay cannot be reviewed.', $data);
        }
        $now = $this->clock->now()->format('Y-m-d H:i:s');

        try {
            $id = $this->db->transaction(function () use ($booking, $userId, $data, $now): int {
                $id = $this->db->insert('reviews', [
                    'booking_id' => $booking->id,
                    'hotel_id' => $booking->hotelId,
                    'user_id' => $userId,
                    'rating' => $data['rating'],
                    'cleanliness' => $data['cleanliness'],
                    'service' => $data['service'],
                    'location' => $data['location'],
                    'value' => $data['value'],
                    'title' => $data['title'],
                    'body' => $data['body'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $this->refreshAverage($booking->hotelId);

                return $id;
            });
        } catch (PDOException $e) {
            if (Connection::isUniqueViolation($e)) {
                throw ValidationException::withMessage('rating', 'You have already reviewed this stay.', $data);
            }
            throw $e;
        }

        $this->notifier->notifyMany($this->hotels->staffUserIds($booking->hotelId), 'review.new', 'New :rating-star review',
            ':guest: “:title”', $this->url->route('manage.reviews', ['hotel' => $booking->hotelId]),
            ['rating' => $data['rating'], 'guest' => $booking->guestName, 'title' => $data['title']]);

        return $id;
    }

    public function reply(int $hotelId, int $reviewId, string $reply): void
    {
        $review = $this->db->selectOne('SELECT id, user_id FROM reviews WHERE id = ? AND hotel_id = ?', [$reviewId, $hotelId])
            ?? throw ValidationException::withMessage('reply', 'Review not found.');
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        $this->db->execute('UPDATE reviews SET reply = ?, replied_at = ?, updated_at = ? WHERE id = ? AND hotel_id = ?', [$reply, $now, $now, $reviewId, $hotelId]);

        $hotel = $this->hotels->name($hotelId) ?? '';
        $this->notifier->notify((int) $review['user_id'], 'review.reply', ':hotel replied to your review', 'Open the hotel page to read the reply.',
            null, ['hotel' => $hotel]);
    }

    public function setHidden(int $reviewId, bool $hidden): bool
    {
        $hotelId = $this->db->scalar('SELECT hotel_id FROM reviews WHERE id = ?', [$reviewId]);
        if ($hotelId === null) {
            return false;
        }
        $this->db->transaction(function () use ($reviewId, $hidden, $hotelId): void {
            $this->db->execute('UPDATE reviews SET is_hidden = ?, updated_at = ? WHERE id = ?', [$hidden ? 1 : 0, $this->clock->now()->format('Y-m-d H:i:s'), $reviewId]);
            $this->refreshAverage((int) $hotelId);
        });

        return true;
    }

    /** @return list<array<string, mixed>> visible reviews, newest first */
    public function published(int $hotelId, int $limit = 6, ?int $beforeId = null): array
    {
        return $this->db->select(
            'SELECT r.*, u.name AS guest_name, b.check_in, b.nights, rt.name AS room_type_name, rt.name_ar AS room_type_name_ar
             FROM reviews r JOIN users u ON u.id = r.user_id JOIN bookings b ON b.id = r.booking_id JOIN room_types rt ON rt.id = b.room_type_id
             WHERE r.hotel_id = ? AND r.is_hidden = 0' . ($beforeId !== null ? ' AND r.id < ?' : '') . ' ORDER BY r.id DESC LIMIT ?',
            $beforeId !== null ? [$hotelId, $beforeId, $limit] : [$hotelId, $limit],
        );
    }

    /** @return list<array<string, mixed>> every review of the hotel for its team, newest first */
    public function forHotel(int $hotelId, int $limit = 50): array
    {
        return $this->db->select(
            'SELECT r.*, u.name AS guest_name, b.reference FROM reviews r JOIN users u ON u.id = r.user_id JOIN bookings b ON b.id = r.booking_id
             WHERE r.hotel_id = ? ORDER BY r.id DESC LIMIT ?',
            [$hotelId, $limit],
        );
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit = 50): array
    {
        return $this->db->select(
            'SELECT r.*, u.name AS guest_name, h.name AS hotel_name FROM reviews r JOIN users u ON u.id = r.user_id JOIN hotels h ON h.id = r.hotel_id
             ORDER BY r.id DESC LIMIT ?',
            [$limit],
        );
    }

    /** A word for an average rating out of 5, as guests read it on booking sites. */
    public static function verdict(float $rating): string
    {
        return match (true) {
            $rating >= 4.8 => 'Exceptional',
            $rating >= 4.5 => 'Excellent',
            $rating >= 4.0 => 'Very good',
            $rating >= 3.5 => 'Good',
            default => 'Fair',
        };
    }

    /** @return array{count: int, rating: ?float, aspects: array<string, ?float>, distribution: array<int, int>} */
    public function summary(int $hotelId): array
    {
        $row = $this->db->selectOne(
            'SELECT COUNT(*) AS n, AVG(rating) AS rating, AVG(cleanliness) AS cleanliness, AVG(service) AS service, AVG(location) AS location, AVG(value) AS value
             FROM reviews WHERE hotel_id = ? AND is_hidden = 0',
            [$hotelId],
        ) ?? [];
        $distribution = array_fill_keys([5, 4, 3, 2, 1], 0);
        foreach ($this->db->select('SELECT rating, COUNT(*) AS n FROM reviews WHERE hotel_id = ? AND is_hidden = 0 GROUP BY rating', [$hotelId]) as $r) {
            $distribution[(int) $r['rating']] = (int) $r['n'];
        }
        $avg = static fn (mixed $v): ?float => $v !== null ? round((float) $v, 1) : null;

        return [
            'count' => (int) ($row['n'] ?? 0),
            'rating' => $avg($row['rating'] ?? null),
            'aspects' => array_map(static fn (string $k) => $avg($row[$k] ?? null), array_combine(array_keys(self::ASPECTS), array_keys(self::ASPECTS))),
            'distribution' => $distribution,
        ];
    }

    private function refreshAverage(int $hotelId): void
    {
        $this->db->execute(
            'UPDATE hotels h SET
                rating_avg = (SELECT ROUND(AVG(rating), 2) FROM reviews WHERE hotel_id = h.id AND is_hidden = 0),
                rating_count = (SELECT COUNT(*) FROM reviews WHERE hotel_id = h.id AND is_hidden = 0)
             WHERE h.id = ?',
            [$hotelId],
        );
    }
}
