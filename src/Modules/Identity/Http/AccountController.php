<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Validation\ValidationException;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Identity\Application\Authenticator;
use App\Modules\Identity\Application\PasswordHasher;
use App\Modules\Identity\Application\UserRepository;

final class AccountController
{
    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly Authenticator $auth,
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
        private readonly UrlGenerator $url,
        private readonly Session $session,
    ) {
    }

    public function edit(Request $request): Response
    {
        return Response::html($this->view->render('account/edit', ['user' => $this->auth->require()]));
    }

    public function updateProfile(Request $request): Response
    {
        $user = $this->auth->require();
        $data = $this->validator->validate($request->all(), [
            'name' => 'required|string|min:3|max:100',
            'phone' => 'nullable|string|regex:/^\+?[0-9 ]{7,20}$/',
        ]);

        $this->users->updateProfile($user->id, (string) $data['name'], $data['phone'] !== null ? (string) $data['phone'] : null);
        $this->auth->refresh();
        $this->session->flash('success', 'Profile updated.');

        return Response::redirect($this->url->route('account.edit'));
    }

    public function updatePassword(Request $request): Response
    {
        $user = $this->auth->require();
        $data = $this->validator->validate($request->all(), [
            'current_password' => 'required|string|max:72',
            'password' => AuthController::PASSWORD_RULE . '|confirmed',
        ]);

        if (!$this->hasher->verify((string) $data['current_password'], $user->passwordHash)) {
            throw ValidationException::withMessage('current_password', 'Your current password is incorrect.');
        }

        $this->users->updatePasswordHash($user->id, $this->hasher->hash((string) $data['password']));
        $this->session->regenerate();
        $this->session->flash('success', 'Password changed.');

        return Response::redirect($this->url->route('account.edit'));
    }
}
