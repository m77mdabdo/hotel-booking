<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Notification\Application\Mailer;

final class FakeMailer implements Mailer
{
    /** @var list<array{to: string, subject: string, html: string}> */
    public array $sent = [];

    public function send(string $to, string $subject, string $html): void
    {
        $this->sent[] = ['to' => $to, 'subject' => $subject, 'html' => $html];
    }
}
