<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

/**
 * Small dependency-injection container with constructor autowiring.
 * Bindings are shared (singletons) by default; use factory() for a new instance per call.
 */
final class Container
{
    /** @var array<string, array{factory: Closure, shared: bool}> */
    private array $bindings = [];

    /** @var array<string, object> */
    private array $instances = [];

    /** @var array<string, true> */
    private array $resolving = [];

    public function set(string $id, Closure $factory): void
    {
        $this->bindings[$id] = ['factory' => $factory, 'shared' => true];
        unset($this->instances[$id]);
    }

    public function factory(string $id, Closure $factory): void
    {
        $this->bindings[$id] = ['factory' => $factory, 'shared' => false];
        unset($this->instances[$id]);
    }

    /** Bind an interface to a concrete class that will be autowired. */
    public function bind(string $abstract, string $concrete): void
    {
        $this->set($abstract, fn (Container $c) => $c->build($concrete));
    }

    public function instance(string $id, object $object): void
    {
        $this->instances[$id] = $object;
    }

    public function has(string $id): bool
    {
        return isset($this->instances[$id]) || isset($this->bindings[$id]) || class_exists($id);
    }

    /**
     * @template T of object
     * @param class-string<T>|string $id
     * @return ($id is class-string<T> ? T : object)
     */
    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (isset($this->bindings[$id])) {
            $binding = $this->bindings[$id];
            $object = ($binding['factory'])($this);
            if ($binding['shared']) {
                $this->instances[$id] = $object;
            }

            return $object;
        }

        $object = $this->build($id);
        $this->instances[$id] = $object;

        return $object;
    }

    public function build(string $class): object
    {
        if (!class_exists($class) && !interface_exists($class)) {
            throw new RuntimeException("Cannot resolve [{$class}]: no binding and class does not exist.");
        }

        if (isset($this->resolving[$class])) {
            throw new RuntimeException("Circular dependency while resolving [{$class}].");
        }

        $reflection = new ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            throw new RuntimeException("[{$class}] is not instantiable; bind it to a concrete class.");
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return new $class();
        }

        $this->resolving[$class] = true;
        try {
            $args = [];
            foreach ($constructor->getParameters() as $parameter) {
                $type = $parameter->getType();
                if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                    $args[] = $this->get($type->getName());
                    continue;
                }

                if ($parameter->isDefaultValueAvailable()) {
                    $args[] = $parameter->getDefaultValue();
                    continue;
                }

                throw new RuntimeException(
                    "Cannot autowire parameter \${$parameter->getName()} of [{$class}]; register a factory."
                );
            }
        } finally {
            unset($this->resolving[$class]);
        }

        return $reflection->newInstanceArgs($args);
    }
}
