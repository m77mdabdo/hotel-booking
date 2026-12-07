<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Notification\Application\Mailer;

/** Development mailer: appends emails to storage/logs/mail.log instead of sending them. */
final class LogMailer implements Mailer
{
    public function __construct(private readonly string $file)
    {
    }

    public function send(string $to, string $subject, string $html): void
    {
        $entry = sprintf("==== %s\nTo: %s\nSubject: %s\n\n%s\n\n", date(DATE_ATOM), $to, $subject, trim(strip_tags($html)));
        @file_put_contents($this->file, $entry, FILE_APPEND | LOCK_EX);
    }
}
