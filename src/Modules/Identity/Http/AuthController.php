<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Core\Http\Middleware\SetLocale;
use App\Core\I18n\Translator;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Validation\ValidationException;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Identity\Application\Authenticator;
use App\Modules\Identity\Application\RegisterUser;
use App\Modules\Identity\Domain\EmailAlreadyRegistered;
use App\Modules\Identity\Domain\InvalidCredentials;

final class AuthController
{
    /** 8+ chars with upper, lower and a digit (no "|" in the pattern: it is the rule separator). */
    public const PASSWORD_RULE = 'required|string|min:8|max:72|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/';

    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly Authenticator $auth,
        private readonly RegisterUser $registerUser,
        private readonly UrlGenerator $url,
        private readonly Session $session,
        private readonly Translator $translator,
    ) {
    }

    public function showLogin(Request $request): Response
    {
        return Response::html($this->view->render('auth/login', [
            'redirect' => $this->url->safeInternal($request->string('redirect'), ''),
        ]));
    }

    public function login(Request $request): Response
    {
        $data = $this->validator->validate($request->all(), [
            'email' => 'required|email|max:190',
            'password' => 'required|string|max:72',
        ]);

        try {
            $user = $this->auth->attempt((string) $data['email'], (string) $data['password']);
        } catch (InvalidCredentials $e) {
            throw ValidationException::withMessage('email', $e->getMessage(), $request->all());
        }

        $this->auth->login($user);

        // A visitor who never picked a language gets the one saved on their account.
        $response = Response::redirect($this->url->safeInternal(
            $request->string('redirect'),
            $user->isPlatformAdmin() ? $this->url->route('admin.dashboard') : $this->url->route('home'),
        ));
        if (!Translator::supports($request->cookie(SetLocale::COOKIE)) && $user->locale !== $this->translator->locale()) {
            $this->translator->setLocale($user->locale);
            $response = $response->withCookie(SetLocale::COOKIE, $user->locale, LocaleController::MAX_AGE, ($this->url->basePath() ?: '/'), $request->isSecure());
        }
        $this->session->flash('success', __('Welcome back, :name.', ['name' => $user->firstName()]));

        return $response;
    }

    public function showRegister(Request $request): Response
    {
        return Response::html($this->view->render('auth/register'));
    }

    public function register(Request $request): Response
    {
        $data = $this->validator->validate($request->all(), [
            'name' => 'required|string|min:3|max:100',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|regex:/^\+?[0-9 ]{7,20}$/',
            'password' => self::PASSWORD_RULE . '|confirmed',
        ], null, ['password' => 'password']);

        try {
            $user = $this->registerUser->handle(
                (string) $data['name'],
                (string) $data['email'],
                $data['phone'] !== null ? (string) $data['phone'] : null,
                (string) $data['password'],
            );
        } catch (EmailAlreadyRegistered $e) {
            throw ValidationException::withMessage('email', $e->getMessage(), $request->all());
        }

        $this->auth->login($user);
        $this->session->flash('success', 'Your account is ready. Welcome to Nuzul!');

        return Response::redirect($this->url->route('home'));
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();
        $this->session->flash('success', 'You have been signed out.');

        return Response::redirect($this->url->route('home'));
    }
}
