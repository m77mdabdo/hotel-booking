<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Http\Middleware;

use App\Core\Http\HttpException;
use App\Core\Http\ParameterizedMiddleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Modules\Hotel\Contracts\HotelAccess;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Infrastructure\PdoHotelRepository;
use App\Modules\Identity\Contracts\CurrentUser;

/**
 * Tenant guard for /manage/hotels/{hotel}/... routes. Usage: "AuthorizeHotel:manage-inventory".
 * Loads the hotel, checks the user's role in *that* hotel and exposes both on the request.
 * Unknown hotel and "not your hotel" both return 404 so ids cannot be probed.
 */
final class AuthorizeHotel implements ParameterizedMiddleware
{
    private string $ability = StaffRole::VIEW;

    public function __construct(
        private readonly CurrentUser $auth,
        private readonly HotelAccess $access,
        private readonly PdoHotelRepository $hotels,
    ) {
    }

    public function withArguments(array $arguments): static
    {
        $clone = clone $this;
        $clone->ability = $arguments[0] ?? StaffRole::VIEW;

        return $clone;
    }

    public function process(Request $request, callable $next): Response
    {
        $user = $this->auth->user() ?? throw new HttpException(401);
        $hotelId = filter_var($request->attribute('hotel'), FILTER_VALIDATE_INT);
        $hotel = $hotelId !== false ? $this->hotels->findById((int) $hotelId) : null;

        $role = $hotel !== null ? $this->access->roleFor($user->id, $hotel->id) : null;
        if ($hotel === null || $role === null) {
            throw HttpException::notFound();
        }
        if (!$role->can($this->ability)) {
            throw HttpException::forbidden('Your role in this hotel does not allow this action.');
        }

        $request->setAttribute('hotelModel', $hotel);
        $request->setAttribute('staffRole', $role);

        return $next($request);
    }
}
