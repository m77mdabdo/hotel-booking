<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Core\Http\Middleware\SetLocale;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\I18n\Translator;
use App\Modules\Identity\Application\UserRepository;
use App\Modules\Identity\Contracts\CurrentUser;

/**
 * Language switch (English / Arabic). Remembered in a cookie for visitors and on the
 * account for signed-in users, so emails follow the same language.
 */
final class LocaleController
{
    public const MAX_AGE = 31536000; // one year

    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly UserRepository $users,
        private readonly UrlGenerator $url,
    ) {
    }

    public function switch(Request $request): Response
    {
        $locale = $request->string('locale');
        $back = self::withoutLangParameter($this->url->safeInternal($request->string('redirect'), $this->url->route('home')));
        if (!Translator::supports($locale)) {
            return Response::redirect($back);
        }

        if (($userId = $this->currentUser->id()) !== null) {
            $this->users->setLocale($userId, $locale);
        }

        return Response::redirect($back)
            ->withCookie(SetLocale::COOKIE, $locale, self::MAX_AGE, $this->url->basePath() ?: '/', $request->isSecure());
    }

    /** A ?lang= in the address would override the choice just made, so it is dropped. */
    private static function withoutLangParameter(string $url): string
    {
        $parts = explode('?', $url, 2);
        if (count($parts) === 1) {
            return $url;
        }
        parse_str($parts[1], $query);
        unset($query['lang']);

        return $parts[0] . ($query === [] ? '' : '?' . http_build_query($query));
    }
}
