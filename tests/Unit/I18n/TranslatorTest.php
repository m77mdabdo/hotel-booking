<?php

declare(strict_types=1);

namespace Tests\Unit\I18n;

use App\Core\I18n\Translator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    private Translator $t;

    protected function setUp(): void
    {
        $dir = sys_get_temp_dir() . '/nuzul-lang-' . getmypid();
        @mkdir($dir);
        file_put_contents($dir . '/ar.php', '<?php return ' . var_export([
            'Welcome back, :name.' => 'مرحبًا بعودتك يا :name.',
            ':count night|:count nights' => [
                'zero' => 'لا ليالٍ', 'one' => 'ليلة واحدة', 'two' => 'ليلتان',
                'few' => ':count ليالٍ', 'many' => ':count ليلة', 'other' => ':count ليلة',
            ],
        ], true) . ';');
        $this->t = new Translator($dir, 'en');
    }

    public function testEnglishIsTheSourceLanguageAndFallback(): void
    {
        self::assertSame('Welcome back, Sara.', $this->t->get('Welcome back, :name.', ['name' => 'Sara']));

        $this->t->setLocale('ar');
        self::assertSame('مرحبًا بعودتك يا Sara.', $this->t->get('Welcome back, :name.', ['name' => 'Sara']));
        self::assertSame('Untranslated line', $this->t->get('Untranslated line'), 'missing keys fall back to English');
        self::assertSame('rtl', $this->t->direction());
    }

    public function testUnsupportedLocalesAreIgnored(): void
    {
        $this->t->setLocale('fr');
        self::assertSame('en', $this->t->locale());
        self::assertSame('ltr', $this->t->direction());
    }

    public function testArabicUsesAllSixPluralCategories(): void
    {
        $this->t->setLocale('ar');
        $key = ':count night|:count nights';

        self::assertSame('لا ليالٍ', $this->t->choice($key, 0));
        self::assertSame('ليلة واحدة', $this->t->choice($key, 1));
        self::assertSame('ليلتان', $this->t->choice($key, 2));
        self::assertSame('5 ليالٍ', $this->t->choice($key, 5));
        self::assertSame('14 ليلة', $this->t->choice($key, 14));
        self::assertSame('100 ليلة', $this->t->choice($key, 100));
    }

    public function testEnglishPluralsComeFromTheKey(): void
    {
        self::assertSame('1 night', $this->t->choice(':count night|:count nights', 1));
        self::assertSame('3 nights', $this->t->choice(':count night|:count nights', 3));
    }

    public function testDatesAndMoneyFollowTheLocale(): void
    {
        $date = new DateTimeImmutable('2027-01-15 15:00');
        self::assertSame('Fri, 15 Jan 2027', $this->t->date($date, 'D, j M Y'));
        self::assertSame('SAR 1,250', $this->t->money(125000, 'SAR'));

        $this->t->setLocale('ar');
        self::assertSame('الجمعة، 15 يناير 2027', $this->t->date($date, 'D, j M Y'));
        self::assertSame('03:00 م', $this->t->date($date, 'h:i A'));
        self::assertSame('1,250 ر.س', $this->t->money(125000, 'SAR'));
    }

    public function testInLocaleRestoresTheCurrentLanguage(): void
    {
        $line = $this->t->inLocale('ar', fn () => $this->t->get('Welcome back, :name.', ['name' => 'Omar']));

        self::assertSame('مرحبًا بعودتك يا Omar.', $line);
        self::assertSame('en', $this->t->locale());
    }

    public function testStoredParametersRenderInTheReadersLanguage(): void
    {
        $params = ['when' => ['date' => '2027-01-15', 'format' => 'j M'], 'total' => ['money' => 65000, 'currency' => 'SAR']];
        self::assertSame('15 Jan · SAR 650', $this->t->get(':when · :total', $params));

        $this->t->setLocale('ar');
        self::assertSame('15 يناير · 650 ر.س', $this->t->get(':when · :total', $params));
    }

    public function testTranslatedTextMapsBackToItsEnglishSource(): void
    {
        self::assertSame('Welcome back, :name.', $this->t->toSource('مرحبًا بعودتك يا :name.'));
        self::assertSame('Riyadh', $this->t->toSource('Riyadh'), 'unknown text is returned unchanged');
        self::assertSame('', $this->t->toSource('  '), 'an empty search never matches an empty translation');
    }
}
