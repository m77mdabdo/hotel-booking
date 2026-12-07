<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Notification\Application\Mailer;
use RuntimeException;

/** Uses PHP mail() (sendmail/SMTP configured in php.ini). Swap for an API provider in production. */
final class NativeMailer implements Mailer
{
    public function __construct(private readonly string $from)
    {
    }

    public function send(string $to, string $subject, string $html): void
    {
        $to = str_replace(["\r", "\n"], '', $to);
        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: Nuzul <' . str_replace(["\r", "\n"], '', $this->from) . '>',
        ]);

        if (!mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, $headers)) {
            throw new RuntimeException('mail() refused the message.');
        }
    }
}
