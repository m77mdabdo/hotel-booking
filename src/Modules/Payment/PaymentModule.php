<?php

declare(strict_types=1);

namespace App\Modules\Payment;

use App\Core\Cache\Cache;
use App\Core\Config;
use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Http\UrlGenerator;
use App\Core\Module;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Payment\Application\GatewayRegistry;
use App\Modules\Payment\Application\RefundCancelledBooking;
use App\Modules\Payment\Contracts\PaymentOptions;
use App\Modules\Payment\Contracts\PaymentAdministration;
use App\Modules\Payment\Application\PaymentAdministrationService;
use App\Modules\Payment\Http\PaymentController;
use App\Modules\Payment\Http\WebhookController;
use App\Core\Support\Clock;
use App\Core\Http\Client\CurlHttpClient;
use App\Core\Http\Client\HttpClient;
use App\Modules\Payment\Infrastructure\PayPalGateway;
use App\Modules\Payment\Infrastructure\SandboxGateway;

final class PaymentModule implements Module
{
    public function register(Container $container): void
    {
        $container->bind(HttpClient::class, CurlHttpClient::class);

        $container->set(SandboxGateway::class, fn (Container $c) => new SandboxGateway(
            $c->get(Cache::class),
            $c->get(UrlGenerator::class),
            (bool) $c->get(Config::class)->get('payment.sandbox_enabled'),
            (string) $c->get(Config::class)->get('payment.sandbox_webhook_secret'),
            $c->get(Clock::class),
        ));

        $container->set(PayPalGateway::class, function (Container $c): PayPalGateway {
            $config = $c->get(Config::class);

            return new PayPalGateway(
                $c->get(HttpClient::class),
                (string) $config->get('payment.paypal.client_id'),
                (string) $config->get('payment.paypal.client_secret'),
                (string) $config->get('payment.paypal.mode', 'sandbox'),
                (string) $config->get('payment.paypal.webhook_id'),
            );
        });

        // Register a new provider here: implement PaymentGateway and add it to the list.
        $container->set(GatewayRegistry::class, fn (Container $c) => new GatewayRegistry([
            $c->get(PayPalGateway::class),
            $c->get(SandboxGateway::class),
        ]));
        $container->set(PaymentOptions::class, fn (Container $c) => $c->get(GatewayRegistry::class));
        $container->bind(PaymentAdministration::class, PaymentAdministrationService::class);
    }

    public function routes(Router $router): void
    {
        $router->post('/webhooks/{provider}', [WebhookController::class, 'receive'], 'webhooks.receive')
            ->middleware(\App\Core\Http\Middleware\Throttle::class . ':webhooks,120,60');

        $router->group('', [Authenticate::class], function (Router $r): void {
            $r->get('/bookings/{reference}/pay', [PaymentController::class, 'start'], 'payments.start');
            $r->post('/bookings/{reference}/pay', [PaymentController::class, 'pay'], 'payments.pay');
            $r->get('/payments/{gateway}/return', [PaymentController::class, 'return'], 'payments.return');
            $r->get('/payments/{gateway}/cancel', [PaymentController::class, 'cancel'], 'payments.cancel');
            $r->get('/payments/sandbox/checkout/{ref}', [PaymentController::class, 'sandboxCheckout'], 'payments.sandbox');
            $r->post('/payments/sandbox/checkout/{ref}', [PaymentController::class, 'sandboxDecide'], 'payments.sandbox.decide');
        });
    }

    public function listeners(EventDispatcher $events): void
    {
        $events->listen(BookingCancelled::class, RefundCancelledBooking::class);
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
