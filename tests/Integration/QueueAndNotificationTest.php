<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Core\Queue\DatabaseQueue;
use App\Core\Queue\Job;
use RuntimeException;
use Tests\Support\AppTestCase;

final class AlwaysFailingJob implements Job
{
    public function handle(Container $container): void
    {
        throw new RuntimeException('SMTP down');
    }
}

final class QueueAndNotificationTest extends AppTestCase
{
    public function testConfirmedBookingEmailIsSentByTheWorkerNotTheRequest(): void
    {
        $guest = $this->factory->user('sara@example.test');
        $booking = $this->factory->reserve($guest, $this->factory->roomType($this->factory->hotel()), '2026-03-20', '2026-03-22');

        self::assertSame([], $this->mailer->sent, 'nothing is sent during the request');

        $handled = $this->app->container()->get(DatabaseQueue::class)->work('mail');

        self::assertSame(1, $handled);
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('sara@example.test', $this->mailer->sent[0]['to']);
        self::assertStringContainsString($booking->reference, $this->mailer->sent[0]['subject']);
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM jobs'));
    }

    public function testEmailsAreWrittenInTheGuestsLanguage(): void
    {
        $guest = $this->factory->user('noura@example.test');
        $this->app->container()->get(\App\Modules\Identity\Application\UserRepository::class)->setLocale($guest->id, 'ar');
        $booking = $this->factory->reserve($guest, $this->factory->roomType($this->factory->hotel()), '2026-03-20', '2026-03-22');

        $this->app->container()->get(DatabaseQueue::class)->work('mail');

        self::assertSame('تأكيد الحجز · ' . $booking->hotelName . ' · ' . $booking->reference, $this->mailer->sent[0]['subject']);
        self::assertStringContainsString('dir="rtl"', $this->mailer->sent[0]['html']);
        self::assertStringContainsString('الجمعة، 20 مارس 2026', $this->mailer->sent[0]['html']);
        self::assertSame('en', $this->app->container()->get(\App\Core\I18n\Translator::class)->locale(), 'the sender keeps their language');
    }

    public function testFailingJobsBackOffAndAreKeptAfterMaxAttempts(): void
    {
        $queue = $this->app->container()->get(DatabaseQueue::class);
        $queue->push(new AlwaysFailingJob());

        for ($i = 1; $i <= DatabaseQueue::MAX_ATTEMPTS; $i++) {
            self::assertSame(1, $queue->work(), "attempt {$i}");
            self::assertSame(0, $queue->work(), 'not retried before the backoff');
            $this->clock->travel('+2 hours');
        }

        $job = $this->db->selectOne('SELECT attempts, failed_at, last_error FROM jobs');
        self::assertSame(DatabaseQueue::MAX_ATTEMPTS, (int) $job['attempts']);
        self::assertNotNull($job['failed_at']);
        self::assertSame('SMTP down', $job['last_error']);
        self::assertSame(0, $queue->work(), 'failed jobs are not picked up again');
    }

    public function testAuditTrailRecordsWhoDidWhat(): void
    {
        $hotel = $this->factory->hotel();
        $this->factory->roomType($hotel, rooms: 2);

        $actions = array_column($this->db->select('SELECT action FROM audit_logs WHERE hotel_id = ? ORDER BY id', [$hotel->id]), 'action');

        self::assertSame(['hotel.created', 'hotel.active', 'room_type.created', 'rooms.created'], $actions);
    }
}
