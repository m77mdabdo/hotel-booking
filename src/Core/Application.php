<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Cache\ArrayCache;
use App\Core\Cache\Cache;
use App\Core\Cache\FileCache;
use App\Core\Database\Connection;
use App\Core\Database\Migrator;
use App\Core\Events\EventDispatcher;
use App\Core\Http\ExceptionHandler;
use App\Core\Http\Kernel;
use App\Core\Http\Middleware\RenderExceptions;
use App\Core\Http\Middleware\ForceHttps;
use App\Core\Http\Middleware\SecurityHeaders;
use App\Core\Http\Middleware\SetLocale;
use App\Core\I18n\Translator;
use App\Core\Http\Middleware\StartSession;
use App\Core\Http\Middleware\VerifyCsrfToken;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\Router;
use App\Core\Http\UrlGenerator;
use App\Core\Log\Logger;
use App\Core\Queue\DatabaseQueue;
use App\Core\Queue\Queue;
use App\Core\Queue\SyncQueue;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Core\Support\SystemClock;
use App\Core\View\View;
use RuntimeException;

/**
 * Composition root: builds the container, registers core services and modules.
 */
final class Application
{
    private static ?self $instance = null;

    private Container $container;

    /** @var list<Module> */
    private array $modules = [];

    /** @var array<string, callable(list<string>): int> */
    private array $commands = [];

    /** @param list<class-string<Module>> $moduleClasses */
    public function __construct(private readonly string $basePath, private readonly Config $config, array $moduleClasses)
    {
        self::$instance = $this;
        $this->container = new Container();
        $this->registerCore();

        foreach ($moduleClasses as $class) {
            $module = new $class();
            $module->register($this->container);
            $this->modules[] = $module;
        }

        $router = $this->container->get(Router::class);
        $events = $this->container->get(EventDispatcher::class);
        foreach ($this->modules as $module) {
            $module->routes($router);
            $module->listeners($events);
            $this->commands = array_merge($this->commands, $module->commands($this->container));
        }
    }

    public static function hasInstance(): bool
    {
        return self::$instance !== null;
    }

    public static function instance(): self
    {
        return self::$instance ?? throw new RuntimeException('Application has not been created.');
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function basePath(string $path = ''): string
    {
        return $this->basePath . ($path === '' ? '' : '/' . ltrim($path, '/'));
    }

    public function handle(Request $request): Response
    {
        return $this->container->get(Kernel::class)->handle($request);
    }

    /** @return array<string, callable(list<string>): int> */
    public function commands(): array
    {
        return $this->commands;
    }

    private function registerCore(): void
    {
        $c = $this->container;
        $config = $this->config;

        $c->instance(self::class, $this);
        $c->instance(Container::class, $c);
        $c->instance(Config::class, $config);

        $c->set(Clock::class, fn () => new SystemClock());
        $c->set(Router::class, fn () => new Router());
        $c->set(Translator::class, fn () => new Translator($this->basePath('resources/lang'), (string) $config->get('app.locale', 'en')));
        $c->set(Session::class, fn () => new Session());
        $c->set(EventDispatcher::class, fn (Container $c) => new EventDispatcher($c));

        $c->set(Connection::class, fn () => new Connection($config->get('database')));
        $c->set(Migrator::class, fn (Container $c) => new Migrator(
            $c->get(Connection::class),
            $this->basePath('database/migrations'),
        ));

        $c->set(Logger::class, fn (Container $c) => new Logger($this->basePath('storage/logs'), $c->get(Clock::class)));

        $c->set(Cache::class, fn (Container $c) => match ($config->get('cache.driver')) {
            'array' => new ArrayCache($c->get(Clock::class)),
            default => new FileCache($this->basePath('storage/cache'), $c->get(Clock::class)),
        });

        $c->set(Queue::class, fn (Container $c) => match ($config->get('queue.driver')) {
            'database' => $c->get(DatabaseQueue::class),
            default => new SyncQueue($c, $c->get(Logger::class)),
        });

        $c->set(UrlGenerator::class, fn (Container $c) => new UrlGenerator(
            $c->get(Router::class),
            (string) $config->get('app.url'),
        ));

        $c->set(View::class, function (Container $c) use ($config) {
            $view = new View($this->basePath('resources/views'));
            $view->share('appName', (string) $config->get('app.name'));

            return $view;
        });

        $c->set(ExceptionHandler::class, fn (Container $c) => new ExceptionHandler(
            $c->get(View::class),
            $c->get(Session::class),
            $c->get(Logger::class),
            $c->get(UrlGenerator::class),
            (bool) $config->get('app.debug'),
        ));

        $c->set(SecurityHeaders::class, fn () => new SecurityHeaders(str_starts_with((string) $config->get('app.url'), 'https')));
        $c->set(ForceHttps::class, fn () => new ForceHttps((string) $config->get('app.url')));

        $c->set(Kernel::class, fn (Container $c) => new Kernel(
            $c,
            $c->get(Router::class),
            $c->get(ExceptionHandler::class),
            [
                ForceHttps::class,
                SecurityHeaders::class,
                StartSession::class,
                SetLocale::class,
                RenderExceptions::class,
                VerifyCsrfToken::class,
                ...$config->get('app.middleware', []),
            ],
        ));
    }
}
