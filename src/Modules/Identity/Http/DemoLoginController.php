<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Core\Config;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Modules\Identity\Application\Authenticator;
use App\Modules\Identity\Application\UserRepository;

/** One-click sign-in to the shared demo accounts; only exists when DEMO_MODE is on. */
final class DemoLoginController
{
    /** Role shown on the login page => [demo account, where it lands]. */
    public const ACCOUNTS = [
        'guest' => ['guest@nuzul.test', 'bookings.index'],
        'owner' => ['owner@nuzul.test', 'manage.index'],
        'manager' => ['manager@nuzul.test', 'manage.index'],
        'reception' => ['reception@nuzul.test', 'manage.index'],
        'admin' => ['admin@nuzul.test', 'admin.dashboard'],
    ];

    public function __construct(
        private readonly Config $config,
        private readonly UserRepository $users,
        private readonly Authenticator $auth,
        private readonly Session $session,
        private readonly UrlGenerator $url,
    ) {
    }

    public function login(Request $request): Response
    {
        $account = self::ACCOUNTS[$request->string('role')] ?? null;
        if (!$this->config->get('app.demo') || $account === null) {
            throw HttpException::notFound();
        }

        $user = $this->users->findByEmail($account[0]);
        if ($user === null || !$user->isActive) {
            throw HttpException::notFound();
        }

        $hours = (int) $this->config->get('app.demo_session_hours', 12);
        $this->auth->loginForDemo($user, $hours);
        $this->session->flash('success', __('You are browsing the demo as :name. The session ends after :hours hours.', ['name' => $user->firstName(), 'hours' => $hours]));

        return Response::redirect($this->url->route($account[1]));
    }
}
