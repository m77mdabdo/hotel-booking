<?php

declare(strict_types=1);

namespace App\Modules\Destination;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Destination\Http\DestinationController;

/** Destinations of the kingdom, their hotels by star category, and the interactive map. */
final class DestinationModule implements Module
{
    public function register(Container $container): void
    {
    }

    public function routes(Router $router): void
    {
        $router->get('/destinations', [DestinationController::class, 'index'], 'destinations.index');
        $router->get('/destinations/{slug}', [DestinationController::class, 'show'], 'destinations.show');
        $router->get('/map', [DestinationController::class, 'map'], 'destinations.map');
        $router->get('/map/{slug}/hotels', [DestinationController::class, 'hotels'], 'destinations.hotels');
    }

    public function listeners(EventDispatcher $events): void
    {
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
