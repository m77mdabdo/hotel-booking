<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application;

interface Mailer
{
    public function send(string $to, string $subject, string $html): void;
}
