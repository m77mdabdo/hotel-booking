<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Middleware\Throttle;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Identity\Application\Authenticator;
use App\Modules\Identity\Application\UserRepository;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Identity\Contracts\UserAdministration;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Http\AccountController;
use App\Modules\Identity\Http\AuthController;
use App\Modules\Identity\Http\DemoLoginController;
use App\Modules\Identity\Http\LocaleController;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Identity\Http\Middleware\RedirectIfAuthenticated;
use App\Modules\Identity\Infrastructure\PdoUserRepository;

final class IdentityModule implements Module
{
    public function register(Container $container): void
    {
        $container->bind(UserRepository::class, PdoUserRepository::class);
        $container->set(UserDirectory::class, fn (Container $c) => $c->get(UserRepository::class));
        $container->set(UserAdministration::class, fn (Container $c) => $c->get(UserRepository::class));
        $container->set(CurrentUser::class, fn (Container $c) => $c->get(Authenticator::class));
    }

    public function routes(Router $router): void
    {
        $router->post('/locale', [LocaleController::class, 'switch'], 'locale.switch')->middleware(Throttle::class . ':locale,30,60');

        $router->group('', [RedirectIfAuthenticated::class], function (Router $r): void {
            $r->get('/login', [AuthController::class, 'showLogin'], 'login');
            $r->post('/login', [AuthController::class, 'login'])->middleware(Throttle::class . ':login,5,60');
            $r->get('/register', [AuthController::class, 'showRegister'], 'register');
            $r->post('/register', [AuthController::class, 'register'])->middleware(Throttle::class . ':register,10,3600');
            $r->post('/demo-login', [DemoLoginController::class, 'login'], 'demo.login')->middleware(Throttle::class . ':demo,20,60');
        });

        $router->group('', [Authenticate::class], function (Router $r): void {
            $r->post('/logout', [AuthController::class, 'logout'], 'logout');
            $r->get('/account', [AccountController::class, 'edit'], 'account.edit');
            $r->put('/account/profile', [AccountController::class, 'updateProfile'], 'account.profile');
            $r->put('/account/password', [AccountController::class, 'updatePassword'], 'account.password')
                ->middleware(Throttle::class . ':password,5,300');
        });
    }

    public function listeners(EventDispatcher $events): void
    {
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
