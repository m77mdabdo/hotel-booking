<?php

declare(strict_types=1);

namespace App\Modules\Payment\Http;

use App\Core\Config;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\View\View;
use App\Modules\Booking\Contracts\BookingPayments;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Payment\Application\GatewayRegistry;
use App\Modules\Payment\Application\PaymentFailed;
use App\Modules\Payment\Application\PaymentService;
use App\Modules\Payment\Infrastructure\SandboxGateway;
use App\Modules\Payment\Jobs\SendSandboxWebhook;
use App\Core\Queue\Queue;

final class PaymentController
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly GatewayRegistry $gateways,
        private readonly BookingPayments $bookings,
        private readonly CurrentUser $auth,
        private readonly UrlGenerator $url,
        private readonly Session $session,
        private readonly View $view,
        private readonly SandboxGateway $sandbox,
        private readonly Config $config,
        private readonly Queue $queue,
    ) {
    }

    /** GET: choose a gateway (or go straight to it when one was chosen at checkout). */
    public function start(Request $request, string $reference): Response
    {
        $user = $this->auth->require();
        $booking = $this->bookings->payableBooking($reference, $user->id);
        if ($booking === null) {
            return $this->backToBooking($reference, 'This booking cannot be paid anymore.');
        }

        $gateway = $request->string('gateway');
        if ($gateway === '' || $this->gateways->get($gateway) === null) {
            return Response::html($this->view->render('payments/choose', [
                'booking' => $booking,
                'gateways' => $this->gateways->availableGateways(),
            ]));
        }

        return $this->redirectToGateway($reference, $gateway, $user->id);
    }

    /** POST from the choose page. */
    public function pay(Request $request, string $reference): Response
    {
        return $this->redirectToGateway($reference, $request->string('gateway'), $this->auth->require()->id);
    }

    public function return(Request $request, string $gateway): Response
    {
        $token = $request->string('token');
        if ($token === '') {
            throw HttpException::notFound();
        }

        try {
            $booking = $this->payments->complete($gateway, $token, $this->auth->require()->id);
            $this->session->flash('success', 'Payment received — your booking is confirmed.');

            return Response::redirect($this->url->route('bookings.show', ['reference' => $booking->reference]));
        } catch (PaymentFailed $e) {
            $this->session->flash('error', $e->getMessage());

            return Response::redirect($this->url->route('bookings.index'));
        }
    }

    public function cancel(Request $request, string $gateway): Response
    {
        $reference = $request->string('booking');
        $this->session->flash('error', 'Payment was cancelled. Your room is held for a few more minutes — you can try again.');

        return $reference !== ''
            ? Response::redirect($this->url->route('bookings.show', ['reference' => $reference]))
            : Response::redirect($this->url->route('bookings.index'));
    }

    /** Local sandbox "hosted checkout" page. */
    public function sandboxCheckout(Request $request, string $ref): Response
    {
        $session = $this->sandbox->isEnabled() ? $this->sandbox->session($ref) : null;
        if ($session === null || $session['state'] !== 'created') {
            throw HttpException::notFound();
        }

        return Response::html($this->view->render('payments/sandbox', ['ref' => $ref, 'session' => $session]));
    }

    public function sandboxDecide(Request $request, string $ref): Response
    {
        if (!$this->sandbox->isEnabled()) {
            throw HttpException::notFound();
        }
        $approved = $request->string('decision') === 'approve';
        $target = $this->sandbox->decide($ref, $approved);
        if ($target === null) {
            throw HttpException::notFound();
        }
        if ($approved) {
            // Like a real provider, the sandbox also notifies the platform by webhook, so the
            // booking is confirmed even if the guest closes the tab before being redirected.
            $this->queue->push(new SendSandboxWebhook($ref), 'webhooks');
        }

        return Response::redirect($target);
    }

    private function redirectToGateway(string $reference, string $gateway, int $userId): Response
    {
        try {
            $url = $this->payments->start(
                $reference,
                $userId,
                $gateway,
                $this->absolute($this->url->route('payments.return', ['gateway' => $gateway])),
                $this->absolute($this->url->route('payments.cancel', ['gateway' => $gateway, 'booking' => $reference])),
            );
        } catch (PaymentFailed $e) {
            return $this->backToBooking($reference, $e->getMessage());
        }

        return Response::redirect($url);
    }

    private function backToBooking(string $reference, string $message): Response
    {
        $this->session->flash('error', $message);

        return Response::redirect($this->url->route('bookings.show', ['reference' => $reference]));
    }

    private function absolute(string $path): string
    {
        $base = (string) $this->config->get('app.url');
        $origin = (string) preg_replace('#^(https?://[^/]+).*$#', '$1', $base);

        return $origin . $path;
    }
}
