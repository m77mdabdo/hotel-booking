<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Session\Session;

final class Csrf
{
    public const FIELD = '_token';

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::FIELD);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->put(self::FIELD, $token);
        }

        return $token;
    }

    public function isValid(?string $given): bool
    {
        $expected = $this->session->get(self::FIELD);

        return is_string($expected) && $expected !== '' && is_string($given) && hash_equals($expected, $given);
    }
}
