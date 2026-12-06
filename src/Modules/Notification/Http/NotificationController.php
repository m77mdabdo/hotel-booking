<?php

declare(strict_types=1);

namespace App\Modules\Notification\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\View\View;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Notification\Application\NotificationCenter;

final class NotificationController
{
    private const PAGE_SIZE = 20;

    public function __construct(
        private readonly NotificationCenter $center,
        private readonly CurrentUser $auth,
        private readonly View $view,
        private readonly UrlGenerator $url,
    ) {
    }

    public function index(Request $request): Response
    {
        $userId = $this->auth->require()->id;
        $before = filter_var($request->query('before'), FILTER_VALIDATE_INT);
        $items = $this->center->latest($userId, self::PAGE_SIZE + 1, $before !== false ? (int) $before : null);
        $hasMore = count($items) > self::PAGE_SIZE;
        $items = array_slice($items, 0, self::PAGE_SIZE);

        return Response::html($this->view->render('notifications/index', [
            'items' => $items,
            'next' => $hasMore ? $items[array_key_last($items)]['id'] : null,
        ]));
    }

    /** Small JSON feed polled by the bell every 30 seconds. */
    public function feed(Request $request): Response
    {
        $userId = $this->auth->require()->id;

        return Response::json([
            'unread' => $this->center->unreadCount($userId),
            'items' => array_map(
                static fn (array $n) => $n + ['time' => fdate($n['created_at'], 'j M, H:i')],
                $this->center->latest($userId, 6),
            ),
        ])->withHeader('Cache-Control', 'no-store');
    }

    /** Marks a notification read and follows its link (internal links only). */
    public function open(Request $request, string $id): Response
    {
        $target = $this->center->markRead($this->auth->require()->id, (int) $id);

        return Response::redirect($this->url->safeInternal($target, $this->url->route('notifications.index')));
    }

    public function readAll(Request $request): Response
    {
        $this->center->markAllRead($this->auth->require()->id);

        return Response::redirect($this->url->previous($request));
    }
}
