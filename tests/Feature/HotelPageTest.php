<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Http\Request;
use Tests\Support\AppTestCase;

/** The public hotel page: gallery, highlights in the reader's language and suggested hotels. */
final class HotelPageTest extends AppTestCase
{
    private const FORM = [
        '_method' => 'PUT',
        'name' => 'Najd Test Hotel',
        'name_ar' => 'فندق نجد التجريبي',
        'city' => 'Riyadh',
        'country' => 'Saudi Arabia',
        'address' => 'King Fahd Road, Riyadh',
        'description' => 'A calm courtyard hotel in the heart of Al Olaya with a shaded pool garden.',
        'star_rating' => 5,
        'check_in_time' => '15:00',
        'check_out_time' => '12:00',
        'free_cancellation_hours' => 48,
    ];

    public function testOwnerSavesGalleryAndHighlightsAndGuestsSeeThemInTheirLanguage(): void
    {
        $hotel = $this->factory->hotel();
        $this->factory->roomType($hotel);
        $this->actingAs((string) $this->db->scalar('SELECT email FROM users WHERE id = ?', [$hotel->ownerId]));

        $this->post("/manage/hotels/{$hotel->id}", self::FORM + [
            'gallery' => "https://images.unsplash.com/photo-lobby\nhttps://images.unsplash.com/photo-pool",
            'highlights' => "[pool] Shaded pool garden | Heated pool under palm trees.\nCentral | Five minutes from Kingdom Centre.",
            'highlights_ar' => "حديقة مسبح مظللة | مسبح دافئ تحت النخيل.\nفي القلب | خمس دقائق من برج المملكة.",
        ]);
        self::assertSame(2, (int) $this->db->scalar('SELECT JSON_LENGTH(gallery) FROM hotels WHERE id = ?', [$hotel->id]));

        $slug = (string) $this->db->scalar('SELECT slug FROM hotels WHERE id = ?', [$hotel->id]);
        $english = $this->get('/hotels/' . $slug)->body();
        self::assertStringContainsString('photo-lobby', $english);
        self::assertStringContainsString('Shaded pool garden', $english);
        self::assertStringContainsString('fa-tint', $english, 'the pool icon is drawn');

        $arabic = $this->app->handle(Request::create('GET', '/hotels/' . $slug, [], ['HTTP_ACCEPT_LANGUAGE' => 'ar']))->body();
        self::assertStringContainsString('حديقة مسبح مظللة', $arabic);
        self::assertStringNotContainsString('Shaded pool garden', $arabic);
    }

    public function testUnsafeGalleryLinkIsRejectedAndNothingIsSaved(): void
    {
        $hotel = $this->factory->hotel();
        $this->actingAs((string) $this->db->scalar('SELECT email FROM users WHERE id = ?', [$hotel->ownerId]));

        $this->post("/manage/hotels/{$hotel->id}", self::FORM + ['gallery' => 'javascript:alert(1)']);

        self::assertNull($this->db->scalar('SELECT gallery FROM hotels WHERE id = ?', [$hotel->id]));
        self::assertNotSame('Najd Test Hotel', $this->db->scalar('SELECT name FROM hotels WHERE id = ?', [$hotel->id]));
    }

    public function testPageSuggestsHotelsInTheSameCityAndElsewhere(): void
    {
        $hotel = $this->factory->hotel(city: 'Riyadh');
        $this->factory->roomType($hotel);
        $neighbour = $this->factory->hotel(city: 'Riyadh');
        $this->factory->roomType($neighbour);
        $away = $this->factory->hotel(city: 'Jeddah');
        $this->factory->roomType($away);
        $hidden = $this->factory->hotel(city: 'Riyadh', active: false);

        $body = $this->get('/hotels/' . $hotel->slug)->body();

        self::assertStringContainsString('/hotels/' . $neighbour->slug, $body);
        self::assertStringContainsString('/hotels/' . $away->slug, $body);
        self::assertStringNotContainsString('/hotels/' . $hidden->slug, $body, 'pending hotels are never suggested');
    }
}
