<?php

declare(strict_types=1);

namespace App\Core\Events;

use App\Core\Container;

/**
 * Synchronous in-process events. Listeners are class names (resolved lazily from the container)
 * implementing Listener; slow work inside a listener should be pushed to the queue.
 */
final class EventDispatcher
{
    /** @var array<class-string, list<class-string<Listener>>> */
    private array $listeners = [];

    public function __construct(private readonly Container $container)
    {
    }

    /**
     * @param class-string $event
     * @param class-string<Listener> $listener
     */
    public function listen(string $event, string $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    public function dispatch(object $event): void
    {
        foreach ($this->listeners[$event::class] ?? [] as $listenerClass) {
            /** @var Listener $listener */
            $listener = $this->container->get($listenerClass);
            $listener->handle($event);
        }
    }

    /** @return list<class-string<Listener>> */
    public function listenersFor(string $event): array
    {
        return $this->listeners[$event] ?? [];
    }
}
