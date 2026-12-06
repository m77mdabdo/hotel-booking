<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Validation\ValidationException;

/**
 * Turns the free-text gallery and highlights fields of the hotel form into the stored lists.
 *
 * Gallery: one photo per line — an https URL or an uploaded file path (uploads/...).
 * Highlights: one per line as "Title | short text"; the Arabic field is matched line by line.
 */
final class HotelContent
{
    public const MAX_PHOTOS = 12;
    public const MAX_HIGHLIGHTS = 6;

    /** Icons the hotel page knows how to draw; a highlight without a known icon gets "star". */
    public const ICONS = ['star', 'pool', 'spa', 'dining', 'breakfast', 'view', 'location', 'family', 'business', 'parking',
        'wifi', 'transfer', 'beach', 'desert', 'mountain', 'heritage', 'prayer', 'quiet', 'value', 'concierge'];

    /** @return list<string> */
    public static function gallery(?string $text): array
    {
        $photos = [];
        foreach (self::lines($text) as $line) {
            $isUrl = str_starts_with($line, 'https://') && filter_var($line, FILTER_VALIDATE_URL) !== false;
            $isUpload = preg_match('#^uploads/[A-Za-z0-9/_.-]+\.(jpe?g|png|webp)$#', $line) === 1 && !str_contains($line, '..');
            if (strlen($line) > 500 || (!$isUrl && !$isUpload)) {
                throw new ValidationException(['gallery' => __('Each photo must be an https link or an uploaded file, one per line.')]);
            }
            $photos[] = $line;
        }
        $photos = array_values(array_unique($photos));
        if (count($photos) > self::MAX_PHOTOS) {
            throw new ValidationException(['gallery' => __('Add up to :max photos.', ['max' => self::MAX_PHOTOS])]);
        }

        return $photos;
    }

    /** @return list<array{icon: string, title: string, title_ar: ?string, text: string, text_ar: ?string}> */
    public static function highlights(?string $english, ?string $arabic): array
    {
        $en = self::lines($english);
        $ar = self::lines($arabic);
        if (count($en) > self::MAX_HIGHLIGHTS) {
            throw new ValidationException(['highlights' => __('Add up to :max highlights.', ['max' => self::MAX_HIGHLIGHTS])]);
        }

        $list = [];
        foreach ($en as $i => $line) {
            [$icon, $title, $text] = self::split($line, 'highlights');
            $titleAr = $textAr = null;
            if (isset($ar[$i])) {
                [, $titleAr, $textAr] = self::split($ar[$i], 'highlights_ar');
            }
            $list[] = ['icon' => $icon, 'title' => $title, 'title_ar' => $titleAr, 'text' => $text, 'text_ar' => $textAr];
        }

        return $list;
    }

    /**
     * Back to the form's text format.
     *
     * @param list<array{icon: string, title: string, title_ar: ?string, text: string, text_ar: ?string}> $highlights
     * @return array{0: string, 1: string}
     */
    public static function highlightsText(array $highlights): array
    {
        $en = $ar = [];
        foreach ($highlights as $h) {
            $prefix = $h['icon'] !== 'star' ? '[' . $h['icon'] . '] ' : '';
            $en[] = $prefix . $h['title'] . ' | ' . $h['text'];
            $ar[] = $h['title_ar'] !== null ? $h['title_ar'] . ' | ' . (string) $h['text_ar'] : '';
        }

        return [implode("\n", $en), rtrim(implode("\n", $ar))];
    }

    /** @return array{0: string, 1: string, 2: string} icon, title, text */
    private static function split(string $line, string $field): array
    {
        $icon = 'star';
        if (preg_match('/^\[([a-z]+)\]\s*/', $line, $m) === 1) {
            $icon = in_array($m[1], self::ICONS, true) ? $m[1] : 'star';
            $line = substr($line, strlen($m[0]));
        }
        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '' || mb_strlen($parts[0]) > 60 || mb_strlen($parts[1]) > 220) {
            throw new ValidationException([$field => __('Write each highlight as "Title | short text" (title up to 60, text up to 220 characters).')]);
        }

        return [$icon, $parts[0], $parts[1]];
    }

    /** @return list<string> */
    private static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text) ?: []), static fn (string $l) => $l !== ''));
    }
}
