<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;

/** Each business module registers its bindings, routes, listeners and console commands. */
interface Module
{
    public function register(Container $container): void;

    public function routes(Router $router): void;

    public function listeners(EventDispatcher $events): void;

    /** @return array<string, callable(list<string>): int> command name => handler */
    public function commands(Container $container): array;
}
