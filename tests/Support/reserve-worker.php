<?php

declare(strict_types=1);

/**
 * Separate OS process used by ConcurrentBookingTest. Waits for a shared start time, then
 * tries to book. Prints "booked" or "full".
 * Args: roomTypeId userId checkIn checkOut startAtMicrotime
 */

use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Application\ReserveRoom;
use App\Modules\Booking\Domain\NoAvailability;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Domain\Stay;
use Tests\Support\TestApplication;

require dirname(__DIR__) . '/bootstrap.php';

[, $roomTypeId, $userId, $checkIn, $checkOut, $startAt] = $argv;

$app = TestApplication::create();
$service = $app->container()->get(BookingService::class);
$command = new ReserveRoom((int) $userId, (int) $roomTypeId, Stay::fromStrings($checkIn, $checkOut), 1, 'Racer ' . $userId,
    "racer{$userId}@example.test", '+966500000000', PaymentMethod::PayAtHotel, bin2hex(random_bytes(16)));

$app->container()->get(App\Core\Database\Connection::class)->pdo(); // connect before the start line

while (microtime(true) < (float) $startAt) {
    usleep(200);
}

try {
    $service->reserve($command);
    echo 'booked';
} catch (NoAvailability) {
    echo 'full';
}
