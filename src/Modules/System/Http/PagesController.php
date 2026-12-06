<?php

declare(strict_types=1);

namespace App\Modules\System\Http;

use App\Core\Database\Connection;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Notification\Contracts\Notifier;

/** Company pages: about, offers, help centre, contact, terms and privacy. */
final class PagesController
{
    public function __construct(
        private readonly View $view,
        private readonly Connection $db,
        private readonly Validator $validator,
        private readonly Session $session,
        private readonly UrlGenerator $url,
        private readonly CurrentUser $auth,
        private readonly Notifier $notifier,
        private readonly Clock $clock,
    ) {
    }

    public function about(Request $request): Response
    {
        return Response::html($this->view->render('pages/about', [
            'stats' => $this->db->selectOne(
                "SELECT (SELECT COUNT(*) FROM hotels WHERE status = 'active') AS hotels,
                        (SELECT COUNT(DISTINCT city) FROM hotels WHERE status = 'active') AS cities,
                        (SELECT COUNT(*) FROM rooms WHERE status = 'available') AS rooms,
                        (SELECT COUNT(*) FROM reviews WHERE is_hidden = 0) AS reviews",
                [],
                true,
            ),
        ]));
    }

    public function offers(Request $request): Response
    {
        return Response::html($this->view->render('pages/offers', [
            'offers' => $this->db->select(
                "SELECT p.code, p.description, p.discount_type, p.discount_value, p.max_discount, p.min_nights, p.ends_on, p.max_uses_per_user,
                        h.name AS hotel, h.name_ar AS hotel_ar, h.slug, h.cover_image, h.city
                 FROM promo_codes p LEFT JOIN hotels h ON h.id = p.hotel_id
                 WHERE p.is_active = 1 AND (p.ends_on IS NULL OR p.ends_on >= CURDATE()) AND (p.max_uses IS NULL OR p.uses < p.max_uses)
                   AND (p.hotel_id IS NULL OR h.status = 'active')
                 ORDER BY p.hotel_id IS NULL DESC, p.id DESC",
                [],
                true,
            ),
        ]));
    }

    public function help(Request $request): Response
    {
        return Response::html($this->view->render('pages/help'));
    }

    public function legal(Request $request, string $page): Response
    {
        if (!in_array($page, ['terms', 'privacy'], true)) {
            throw HttpException::notFound();
        }

        return Response::html($this->view->render('pages/' . $page));
    }

    public function contact(Request $request): Response
    {
        return Response::html($this->view->render('pages/contact', ['user' => $this->auth->user()]));
    }

    public function sendContact(Request $request): Response
    {
        $data = $this->validator->validate($request->all(), [
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:190',
            'topic' => 'required|in:booking,partner,billing,other',
            'reference' => ['nullable', 'string', 'regex:/^[A-Z0-9]{10}$/'],
            'message' => 'required|string|min:10|max:3000',
        ]);
        $this->db->insert('contact_messages', [
            'name' => $data['name'],
            'email' => mb_strtolower((string) $data['email']),
            'topic' => $data['topic'],
            'reference' => $data['reference'],
            'message' => $data['message'],
            'user_id' => $this->auth->id(),
            'ip' => $request->ip(),
            'created_at' => $this->clock->now()->format('Y-m-d H:i:s'),
        ]);
        $admins = array_map('intval', array_column($this->db->select("SELECT id FROM users WHERE role = 'platform_admin' AND is_active = 1"), 'id'));
        $this->notifier->notifyMany($admins, 'contact.new', 'New message from :name', ':topic — :email', $this->url->route('admin.messages'),
            ['name' => (string) $data['name'], 'topic' => ['t' => ucfirst((string) $data['topic'])], 'email' => (string) $data['email']]);
        $this->session->flash('success', 'Thanks — we have your message and reply within one working day.');

        return Response::redirect($this->url->route('pages.contact'));
    }

    public function messages(Request $request): Response
    {
        return Response::html($this->view->render('admin/messages', [
            'messages' => $this->db->select('SELECT * FROM contact_messages ORDER BY handled_at IS NOT NULL, id DESC LIMIT 100'),
        ]));
    }

    public function handle(Request $request, string $id): Response
    {
        $this->db->execute('UPDATE contact_messages SET handled_at = ? WHERE id = ? AND handled_at IS NULL', [$this->clock->now()->format('Y-m-d H:i:s'), (int) $id]);

        return Response::redirect($this->url->route('admin.messages'));
    }
}
