<?php

declare(strict_types=1);

namespace App\Core\I18n;

use DateTimeInterface;

/**
 * English is the source language: keys are the English strings themselves, so a missing
 * translation falls back to readable English. Other locales live in resources/lang/{locale}.php.
 *
 *   __('Welcome back')                         → "مرحبًا بعودتك"
 *   __('Booking :ref cancelled', ['ref' => …])  → placeholders are replaced after lookup
 *   __n(':count night|:count nights', 3)        → plural forms per CLDR category (Arabic has six)
 */
final class Translator
{
    public const LOCALES = ['en' => 'English', 'ar' => 'العربية'];
    public const RTL = ['ar'];

    private const AR_MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    private const AR_DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    private string $locale;

    /** @var array<string, array<string, string|array<string, string>>> */
    private array $catalogs = [];

    public function __construct(private readonly string $directory, private readonly string $fallback = 'en')
    {
        $this->locale = self::supports($fallback) ? $fallback : 'en';
    }

    public static function supports(?string $locale): bool
    {
        return $locale !== null && isset(self::LOCALES[$locale]);
    }

    /** The configured default language (used when the visitor has no preference). */
    public function defaultLocale(): string
    {
        return self::supports($this->fallback) ? $this->fallback : 'en';
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        if (self::supports($locale)) {
            $this->locale = $locale;
        }
    }

    public function direction(): string
    {
        return in_array($this->locale, self::RTL, true) ? 'rtl' : 'ltr';
    }

    /**
     * Runs $callback in another locale (emails in the recipient's language) and restores the current one.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function inLocale(string $locale, callable $callback): mixed
    {
        $previous = $this->locale;
        $this->setLocale($locale);
        try {
            return $callback();
        } finally {
            $this->locale = $previous;
        }
    }

    /** @param array<string, mixed> $replace */
    public function get(string $key, array $replace = []): string
    {
        $line = $this->catalog()[$key] ?? $key;
        if (is_array($line)) {
            $line = $line['other'] ?? $key;
        }

        return $this->replace($line, $replace);
    }

    /**
     * @param string $key English "singular|plural" pair
     * @param array<string, mixed> $replace
     */
    public function choice(string $key, int $count, array $replace = []): string
    {
        $replace['count'] ??= $count;
        $line = $this->catalog()[$key] ?? null;

        if (is_array($line)) {
            $category = $this->pluralCategory($count);
            $text = $line[$category] ?? $line['other'] ?? $key;
        } else {
            $forms = explode('|', is_string($line) ? $line : $key);
            $text = $count === 1 ? $forms[0] : ($forms[1] ?? $forms[0]);
        }

        return $this->replace($text, $replace);
    }

    /**
     * Maps a translated phrase back to its English source (e.g. a city typed in Arabic → "Riyadh"),
     * so searches work in either language. Unknown text is returned unchanged.
     */
    public function toSource(string $text): string
    {
        $needle = trim($text);
        if ($needle === '') {
            return '';
        }
        foreach (array_keys(self::LOCALES) as $locale) {
            if ($locale === 'en') {
                continue;
            }
            $previous = $this->locale;
            $this->locale = $locale;
            $catalog = $this->catalog();
            $this->locale = $previous;
            $key = array_search($needle, array_filter($catalog, 'is_string'), true);
            if (is_string($key)) {
                return $key;
            }
        }

        return $needle;
    }

    /**
     * Formats a date with PHP date() letters; month and day names follow the locale.
     * Supported letters: D l j d n m M F Y y H G i A a.
     */
    public function date(DateTimeInterface $date, string $format): string
    {
        if ($this->locale !== 'ar') {
            return $date->format($format);
        }

        $out = '';
        $length = strlen($format);
        for ($i = 0; $i < $length; $i++) {
            $char = $format[$i];
            if ($char === '\\' && $i + 1 < $length) {
                $out .= $format[++$i];
                continue;
            }
            $out .= match ($char) {
                'D', 'l' => self::AR_DAYS[(int) $date->format('w')],
                'M', 'F' => self::AR_MONTHS[(int) $date->format('n') - 1],
                'A', 'a' => $date->format('A') === 'AM' ? 'ص' : 'م',
                ',' => '،',
                default => ctype_alpha($char) ? $date->format($char) : $char,
            };
        }

        return $out;
    }

    public function money(int $minorUnits, string $currency): string
    {
        $amount = number_format($minorUnits / 100, $minorUnits % 100 === 0 ? 0 : 2);
        if ($this->locale === 'ar') {
            $symbol = ['SAR' => 'ر.س', 'USD' => 'دولار', 'EUR' => 'يورو'][$currency] ?? $currency;

            return $amount . ' ' . $symbol;
        }

        return $currency . ' ' . $amount;
    }

    /** CLDR plural categories; Arabic uses zero/one/two/few/many/other. */
    private function pluralCategory(int $n): string
    {
        if ($this->locale !== 'ar') {
            return $n === 1 ? 'one' : 'other';
        }
        $mod100 = $n % 100;

        return match (true) {
            $n === 0 => 'zero',
            $n === 1 => 'one',
            $n === 2 => 'two',
            $mod100 >= 3 && $mod100 <= 10 => 'few',
            $mod100 >= 11 && $mod100 <= 99 => 'many',
            default => 'other',
        };
    }

    /** @param array<string, mixed> $replace */
    private function replace(string $line, array $replace): string
    {
        if ($replace === []) {
            return $line;
        }
        // Longest keys first so ":hotel_name" is not broken by ":hotel".
        uksort($replace, static fn (string $a, string $b) => strlen($b) <=> strlen($a));
        foreach ($replace as $name => $value) {
            $line = str_replace(':' . $name, $this->stringify($value), $line);
        }

        return $line;
    }

    /**
     * Values may carry formatting hints so stored data (notifications) renders in the reader's locale:
     *   ['date' => '2026-12-06', 'format' => 'j M']   ['money' => 65000, 'currency' => 'SAR']   ['t' => 'manager']
     */
    private function stringify(mixed $value): string
    {
        if (is_array($value)) {
            if (isset($value['date'])) {
                return $this->date(new \DateTimeImmutable((string) $value['date']), (string) ($value['format'] ?? 'j M Y'));
            }
            if (isset($value['money'])) {
                return $this->money((int) $value['money'], (string) ($value['currency'] ?? 'SAR'));
            }
            if (isset($value['t'])) {
                return $this->get((string) $value['t']);
            }

            return '';
        }
        if ($value instanceof DateTimeInterface) {
            return $this->date($value, 'j M Y');
        }

        return (string) $value;
    }

    /** @return array<string, string|array<string, string>> */
    private function catalog(): array
    {
        if ($this->locale === 'en') {
            return $this->catalogs['en'] ??= is_file($this->directory . '/en.php') ? require $this->directory . '/en.php' : [];
        }

        if (!isset($this->catalogs[$this->locale])) {
            $file = $this->directory . '/' . $this->locale . '.php';
            $this->catalogs[$this->locale] = is_file($file) ? require $file : [];
        }

        return $this->catalogs[$this->locale];
    }
}
