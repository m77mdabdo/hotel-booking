<?php

declare(strict_types=1);

namespace App\Modules\Notification\Contracts;

/** Send an in-app notification (the bell). Any module may use this contract. */
interface Notifier
{
    public function notify(int $userId, string $type, string $title, string $body, ?string $url = null): void;

    /** @param list<int> $userIds */
    public function notifyMany(array $userIds, string $type, string $title, string $body, ?string $url = null): void;
}
