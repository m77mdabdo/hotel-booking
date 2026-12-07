<?php

declare(strict_types=1);

namespace App\Modules\Notification\Contracts;

/** Send an in-app notification (the bell). Any module may use this contract. */
interface Notifier
{
    /**
     * Title and body are English source lines with :placeholders; $params fills them when each reader
     * opens the bell, so the text appears in that reader's language. Values may be plain strings or
     * formatting hints: ['date' => 'Y-m-d', 'format' => 'j M'], ['money' => minor, 'currency' => 'SAR'], ['t' => 'Manager'].
     *
     * @param array<string, mixed> $params
     */
    public function notify(int $userId, string $type, string $title, string $body, ?string $url = null, array $params = []): void;

    /** @param list<int> $userIds */
    public function notifyMany(array $userIds, string $type, string $title, string $body, ?string $url = null, array $params = []): void;
}
