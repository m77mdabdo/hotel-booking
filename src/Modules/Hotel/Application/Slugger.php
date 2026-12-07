<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

final class Slugger
{
    public static function slugify(string $text): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));

        return $slug !== '' ? $slug : 'hotel';
    }

    /** @param callable(string): bool $exists */
    public static function unique(string $text, callable $exists): string
    {
        $base = self::slugify($text);
        $slug = $base;
        for ($i = 2; $exists($slug); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
