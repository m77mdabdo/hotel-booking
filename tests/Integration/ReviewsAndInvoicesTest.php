<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database\Connection;
use App\Modules\Billing\Application\InvoiceService;
use App\Modules\Billing\Application\ZatcaQr;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Review\Application\ReviewService;
use App\Core\Validation\ValidationException;
use Tests\Support\AppTestCase;

final class ReviewsAndInvoicesTest extends AppTestCase
{
    private Hotel $hotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hotel = $this->factory->hotel();
        $this->db()->execute("UPDATE hotels SET legal_name = 'Najd Hospitality Co.', vat_number = '310123456700003' WHERE id = ?", [$this->hotel->id]);
    }

    public function testOnlyACompletedStayCanBeReviewedAndOnlyOnce(): void
    {
        $guest = $this->factory->user();
        $booking = $this->factory->reserve($guest, $this->factory->roomType($this->hotel), '2026-03-10', '2026-03-12');
        $reviews = $this->app->container()->get(ReviewService::class);

        self::assertFalse($reviews->canReview($booking, $guest->id), 'not before the stay');
        $done = $this->checkOut($booking);
        self::assertFalse($reviews->canReview($done, $this->factory->user()->id), 'not someone else');
        self::assertTrue($reviews->canReview($done, $guest->id));

        $reviews->submit($done, $guest->id, ['rating' => 4, 'cleanliness' => 5, 'service' => 4, 'location' => 5, 'value' => 3, 'title' => 'Quiet and central', 'body' => 'Easy check-in, spotless room and a short walk to the metro.']);
        $this->expectException(ValidationException::class);
        $reviews->submit($done, $guest->id, ['rating' => 1, 'cleanliness' => 1, 'service' => 1, 'location' => 1, 'value' => 1, 'title' => 'Again', 'body' => 'A second review must not be possible.']);
    }

    public function testHotelAverageFollowsVisibleReviews(): void
    {
        $reviews = $this->app->container()->get(ReviewService::class);
        $ids = [];
        foreach ([5, 3] as $rating) {
            $guest = $this->factory->user();
            $done = $this->checkOut($this->factory->reserve($guest, $this->factory->roomType($this->hotel), '2026-03-10', '2026-03-11'));
            $ids[] = $reviews->submit($done, $guest->id, ['rating' => $rating, 'cleanliness' => $rating, 'service' => $rating, 'location' => $rating, 'value' => $rating, 'title' => 'Stay', 'body' => 'Twenty characters or more of honest feedback.']);
        }
        self::assertSame(['4.00', 2], $this->rating());

        $reviews->setHidden($ids[1], true);
        self::assertSame(['5.00', 1], $this->rating(), 'a hidden review leaves the average');
        self::assertSame(5.0, $reviews->summary($this->hotel->id)['rating']);
    }

    public function testCheckOutIssuesOneNumberedVatInvoiceAndCancellingAPaidOneGivesACreditNote(): void
    {
        $guest = $this->factory->user();
        $done = $this->checkOut($this->factory->reserve($guest, $this->factory->roomType($this->hotel, priceSar: 575), '2026-03-10', '2026-03-12'));
        $invoices = $this->app->container()->get(InvoiceService::class);
        $invoice = $invoices->forBooking($done->id)[0];

        self::assertSame('INV-' . $this->hotel->id . '-000001', $invoice['number']);
        self::assertSame(115000, (int) $invoice['total']);
        self::assertSame(15000, (int) $invoice['vat'], 'prices include 15% VAT');
        self::assertSame(100000, (int) $invoice['subtotal']);
        self::assertSame('Najd Hospitality Co.', $invoice['seller_name']);
        self::assertSame($invoice['id'], $invoices->issueFor($done->id), 'issuing twice returns the same invoice');

        $qr = ZatcaQr::decode((string) $invoice['qr']);
        self::assertSame(['Najd Hospitality Co.', '310123456700003', '1150.00', '150.00'], [$qr[1], $qr[2], $qr[4], $qr[5]]);
        self::assertMatchesRegularExpression('/^2026-03-10T10:00:00\+03:00$/', $qr[3]);
    }

    public function testCreditNoteOnlyForInvoicedBookings(): void
    {
        $invoices = $this->app->container()->get(InvoiceService::class);
        $booking = $this->factory->reserve($this->factory->user(), $this->factory->roomType($this->hotel), '2026-03-20', '2026-03-22');
        self::assertNull($invoices->creditFor($booking->id), 'nothing to credit before an invoice');

        $invoices->issueFor($booking->id);
        $creditId = $invoices->creditFor($booking->id);
        self::assertSame('CN-' . $this->hotel->id . '-000002', $invoices->find((int) $creditId)['number'], 'one gap-free sequence per hotel');
    }

    public function testInvoicesAndReviewsStayWithTheirGuestAndHotel(): void
    {
        $guest = $this->factory->user('owner-guest@example.test');
        $done = $this->checkOut($this->factory->reserve($guest, $this->factory->roomType($this->hotel), '2026-03-10', '2026-03-12'));
        $invoiceId = (int) $this->app->container()->get(InvoiceService::class)->forBooking($done->id)[0]['id'];
        $other = $this->factory->hotel();

        $this->factory->user('stranger@example.test');
        $this->actingAs('stranger@example.test');
        self::assertSame(404, $this->get("/bookings/{$done->reference}/invoices/{$invoiceId}")->status(), 'another guest cannot open the invoice');
        self::assertNotSame(200, $this->get("/bookings/{$done->reference}/review")->status(), 'another guest cannot review the stay');
        $this->post('/logout');

        $this->actingAs((string) $this->db()->scalar('SELECT email FROM users WHERE id = ?', [$other->ownerId]));
        self::assertSame(404, $this->get("/manage/hotels/{$other->id}/invoices/{$invoiceId}")->status(), 'another hotel cannot open the invoice');
        $this->post('/logout');

        $this->actingAs('owner-guest@example.test');
        self::assertSame(200, $this->get("/bookings/{$done->reference}/invoices/{$invoiceId}")->status());
        self::assertSame(200, $this->get("/bookings/{$done->reference}/review")->status());
    }

    public function testHotelStaffSeeTheInvoiceListWithInvoicesAndCreditNotes(): void
    {
        $done = $this->checkOut($this->factory->reserve($this->factory->user(), $this->factory->roomType($this->hotel), '2026-03-10', '2026-03-12'));
        $this->app->container()->get(InvoiceService::class)->creditFor($done->id);

        $this->actingAs((string) $this->db()->scalar('SELECT email FROM users WHERE id = ?', [$this->hotel->ownerId]));
        foreach (['en', 'ar'] as $lang) {
            $page = $this->get("/manage/hotels/{$this->hotel->id}/invoices?lang={$lang}");
            self::assertSame(200, $page->status(), $lang);
            self::assertStringContainsString('INV-' . $this->hotel->id . '-', $page->body());
            self::assertStringContainsString('CN-' . $this->hotel->id . '-', $page->body());

            $invoiceId = (int) $this->app->container()->get(InvoiceService::class)->forBooking($done->id)[0]['id'];
            self::assertSame(200, $this->get("/manage/hotels/{$this->hotel->id}/invoices/{$invoiceId}?lang={$lang}")->status(), $lang . ' invoice page');
        }
    }

    public function testMonthTotalsCountOnlyThatMonthAndNetCreditNotes(): void
    {
        $invoices = $this->app->container()->get(InvoiceService::class);
        $first = $this->factory->reserve($this->factory->user(), $this->factory->roomType($this->hotel), '2026-03-20', '2026-03-22');
        $second = $this->factory->reserve($this->factory->user(), $this->factory->roomType($this->hotel), '2026-03-24', '2026-03-26');
        $invoices->issueFor($first->id);
        $invoices->issueFor($second->id);
        $invoices->creditFor($second->id);

        $issued = (string) $this->db()->scalar('SELECT issued_at FROM invoices WHERE booking_id = ? LIMIT 1', [$first->id]);
        $month = substr($issued, 0, 7);
        $totals = $invoices->totals($this->hotel->id, $month);

        self::assertSame(3, $totals['count'], 'two invoices and one credit note');
        self::assertSame((int) $this->db()->scalar("SELECT total FROM invoices WHERE booking_id = ? AND type = 'invoice'", [$first->id]), $totals['total'], 'the credit note cancels the second invoice');

        $next = (new \DateTimeImmutable($month . '-01'))->modify('+1 month')->format('Y-m');
        self::assertSame(0, $invoices->totals($this->hotel->id, $next)['count'], 'nothing leaks into the next month');
    }

    private function checkOut(Booking $booking): Booking
    {
        $service = $this->app->container()->get(BookingService::class);
        $service->transitionByStaff($booking->hotelId, $booking->id, BookingStatus::CheckedIn, 1);

        return $service->transitionByStaff($booking->hotelId, $booking->id, BookingStatus::CheckedOut, 1);
    }

    /** @return array{0: ?string, 1: int} */
    private function rating(): array
    {
        $row = $this->db()->selectOne('SELECT rating_avg, rating_count FROM hotels WHERE id = ?', [$this->hotel->id]);

        return [$row['rating_avg'], (int) $row['rating_count']];
    }

    private function db(): Connection
    {
        return $this->app->container()->get(Connection::class);
    }
}
