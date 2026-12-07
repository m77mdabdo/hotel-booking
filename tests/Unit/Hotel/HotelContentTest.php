<?php

declare(strict_types=1);

namespace Tests\Unit\Hotel;

use App\Core\Validation\ValidationException;
use App\Modules\Hotel\Application\HotelContent;
use PHPUnit\Framework\TestCase;

final class HotelContentTest extends TestCase
{
    public function testGalleryKeepsHttpsLinksAndUploadsInOrderWithoutDuplicates(): void
    {
        $photos = HotelContent::gallery("https://images.unsplash.com/photo-1\n\n uploads/hotels/a1.jpg \nhttps://images.unsplash.com/photo-1\n");

        self::assertSame(['https://images.unsplash.com/photo-1', 'uploads/hotels/a1.jpg'], $photos);
        self::assertSame([], HotelContent::gallery(null));
    }

    /** @dataProvider unsafePhotos */
    public function testGalleryRejectsAnythingElse(string $line): void
    {
        $this->expectException(ValidationException::class);
        HotelContent::gallery($line);
    }

    /** @return iterable<array{string}> */
    public static function unsafePhotos(): iterable
    {
        yield 'plain http' => ['http://example.com/a.jpg'];
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'quote breaking out' => ['https://example.com/a.jpg" onerror="x'];
        yield 'path traversal' => ['uploads/../.env.jpg'];
        yield 'not an image upload' => ['uploads/hotels/a.php'];
    }

    public function testGalleryHasALimit(): void
    {
        $this->expectException(ValidationException::class);
        HotelContent::gallery(implode("\n", array_map(static fn (int $i) => 'https://cdn.example.com/' . $i . '.jpg', range(1, HotelContent::MAX_PHOTOS + 1))));
    }

    public function testHighlightsPairEnglishAndArabicLinesAndReadIcons(): void
    {
        $list = HotelContent::highlights("[pool] Shaded pool garden | Heated pool under palm trees.\nCentral | Five minutes from Kingdom Centre.", "حديقة مسبح مظللة | مسبح دافئ تحت النخيل.");

        self::assertSame(['icon' => 'pool', 'title' => 'Shaded pool garden', 'title_ar' => 'حديقة مسبح مظللة', 'text' => 'Heated pool under palm trees.', 'text_ar' => 'مسبح دافئ تحت النخيل.'], $list[0]);
        self::assertSame(['icon' => 'star', 'title' => 'Central', 'title_ar' => null, 'text' => 'Five minutes from Kingdom Centre.', 'text_ar' => null], $list[1]);

        [$en, $ar] = HotelContent::highlightsText($list);
        self::assertSame($list, HotelContent::highlights($en, $ar), 'the form text round-trips');
    }

    public function testUnknownIconFallsBackToStar(): void
    {
        self::assertSame('star', HotelContent::highlights('[rocket] Title | Text', null)[0]['icon']);
    }

    public function testHighlightNeedsTitleAndText(): void
    {
        $this->expectException(ValidationException::class);
        HotelContent::highlights('Only a title', null);
    }
}
