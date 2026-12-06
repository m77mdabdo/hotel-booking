<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Http;

use App\Core\Database\Connection;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\View;
use App\Modules\Destination\Application\DestinationDirectory;
use App\Modules\Hotel\Application\HotelSearch;

final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly HotelSearch $search,
        private readonly DestinationDirectory $destinations,
        private readonly Connection $db,
    ) {
    }

    public function index(Request $request): Response
    {
        $destinations = $this->destinations->all();

        return Response::html($this->view->render('home', [
            'featured' => $this->search->featured(6),
            'cities' => $this->search->cities(),
            'destinations' => $destinations,
            'stats' => [
                'hotels' => array_sum(array_column($destinations, 'hotels')),
                'cities' => count(array_filter($destinations, static fn (array $d) => $d['hotels'] > 0)),
                'reviews' => (int) $this->db->scalar('SELECT COUNT(*) FROM reviews WHERE is_hidden = 0', [], true),
            ],
            'reviews' => $this->db->select(
                "SELECT r.rating, r.title, r.body, u.name AS guest, h.name AS hotel, h.name_ar AS hotel_ar, h.slug, h.city
                 FROM reviews r JOIN users u ON u.id = r.user_id JOIN hotels h ON h.id = r.hotel_id
                 WHERE r.is_hidden = 0 AND r.rating = 5 ORDER BY r.id DESC LIMIT 3",
                [],
                true,
            ),
            'offers' => $this->db->select(
                "SELECT p.code, p.description, p.discount_type, p.discount_value, p.min_nights, h.name AS hotel, h.name_ar AS hotel_ar, h.slug
                 FROM promo_codes p LEFT JOIN hotels h ON h.id = p.hotel_id
                 WHERE p.is_active = 1 AND (p.ends_on IS NULL OR p.ends_on >= CURDATE()) AND (p.max_uses IS NULL OR p.uses < p.max_uses)
                 ORDER BY p.hotel_id IS NULL DESC, p.id LIMIT 3",
                [],
                true,
            ),
        ]));
    }
}
