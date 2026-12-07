<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Container;
use PHPUnit\Framework\TestCase;
use RuntimeException;

interface GreeterContract
{
}

final class Greeter implements GreeterContract
{
}

final class NeedsGreeter
{
    public function __construct(public readonly GreeterContract $greeter, public readonly int $retries = 3)
    {
    }
}

final class LoopA
{
    public function __construct(public LoopB $b)
    {
    }
}

final class LoopB
{
    public function __construct(public LoopA $a)
    {
    }
}

final class ContainerTest extends TestCase
{
    public function testAutowiresConstructorDependenciesThroughBindings(): void
    {
        $container = new Container();
        $container->bind(GreeterContract::class, Greeter::class);

        $service = $container->get(NeedsGreeter::class);

        self::assertInstanceOf(Greeter::class, $service->greeter);
        self::assertSame(3, $service->retries);
    }

    public function testSharedBindingsReturnTheSameInstance(): void
    {
        $container = new Container();
        $container->set('clock', fn () => new \stdClass());

        self::assertSame($container->get('clock'), $container->get('clock'));
    }

    public function testFactoryBindingsReturnNewInstances(): void
    {
        $container = new Container();
        $container->factory('obj', fn () => new \stdClass());

        self::assertNotSame($container->get('obj'), $container->get('obj'));
    }

    public function testUnboundInterfaceFailsWithClearMessage(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not instantiable');

        (new Container())->get(GreeterContract::class);
    }

    public function testCircularDependenciesAreDetected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Circular dependency');

        (new Container())->get(LoopA::class);
    }
}
