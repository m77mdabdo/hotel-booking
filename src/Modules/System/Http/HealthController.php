<?php

declare(strict_types=1);

namespace App\Modules\System\Http;

use App\Core\Database\Connection;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Throwable;

/** Load-balancer health check. */
final class HealthController
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function __invoke(Request $request): Response
    {
        try {
            $this->db->scalar('SELECT 1');

            return Response::json(['status' => 'ok']);
        } catch (Throwable) {
            return Response::json(['status' => 'degraded', 'database' => 'unreachable'], 503);
        }
    }

    public function check(Request $request): Response
    {
        return $this($request);
    }
}
