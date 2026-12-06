<?php

declare(strict_types=1);

namespace App\Modules\Destination\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\View\View;
use App\Modules\Destination\Application\DestinationDirectory;

final class DestinationController
{
    public function __construct(
        private readonly View $view,
        private readonly DestinationDirectory $destinations,
        private readonly UrlGenerator $url,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('destinations/index', ['destinations' => $this->destinations->all()]));
    }

    public function show(Request $request, string $slug): Response
    {
        $destination = $this->destinations->find($slug) ?? throw HttpException::notFound();
        $stars = $this->stars($request);

        return Response::html($this->view->render('destinations/show', [
            'destination' => $destination,
            'hotels' => $this->destinations->hotels($destination['name'], $stars),
            'starCounts' => $this->destinations->starCounts($destination['name']),
            'stars' => $stars,
            'others' => array_values(array_filter($this->destinations->all(), static fn (array $d) => $d['slug'] !== $slug)),
        ]));
    }

    public function map(Request $request): Response
    {
        return Response::html($this->view->render('destinations/map', [
            'destinations' => $this->destinations->all(),
            'selected' => $request->string('city'),
        ]));
    }

    /** JSON for the map: one destination's hotels, optionally one star category. */
    public function hotels(Request $request, string $slug): Response
    {
        $destination = $this->destinations->find($slug) ?? throw HttpException::notFound();
        $stars = $this->stars($request);

        return Response::json([
            'destination' => [
                'slug' => $destination['slug'],
                'name' => $destination['label'],
                'tagline' => $destination['tagline'],
                'url' => $this->url->route('destinations.show', ['slug' => $destination['slug']]),
            ],
            'stars' => $this->destinations->starCounts($destination['name']),
            'hotels' => array_map(fn (array $h) => [
                'name' => $h['name'],
                'district' => $h['district'] !== null ? __($h['district']) : null,
                'stars' => $h['stars'],
                'rating' => $h['rating'],
                'reviews' => $h['reviews'],
                'price' => $h['price_from'] !== null ? money($h['price_from'], $h['currency']) : null,
                'image' => $h['image'] !== null ? image_url($h['image'], 'assets/img/demo/image_2.jpg', 480) : null,
                'lat' => $h['latitude'],
                'lng' => $h['longitude'],
                'url' => $this->url->route('hotels.show', ['slug' => $h['slug']]),
            ], $this->destinations->hotels($destination['name'], $stars, 30)),
        ])->withHeader('Cache-Control', 'public, max-age=60');
    }

    private function stars(Request $request): ?int
    {
        $stars = filter_var($request->query('stars'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]]);

        return $stars === false ? null : $stars;
    }
}
