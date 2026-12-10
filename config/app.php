<?php

declare(strict_types=1);

use App\Core\Support\Env;

/*
 * All configuration in one array, read from .env. Nothing secret lives in this file.
 */
return [
    'app' => [
        'name' => Env::get('APP_NAME', 'Nuzul'),
        'env' => Env::get('APP_ENV', 'production'),
        'debug' => (bool) Env::get('APP_DEBUG', false),
        'url' => rtrim((string) Env::get('APP_URL', 'http://localhost/hotel-booking'), '/'),
        'timezone' => Env::get('APP_TIMEZONE', 'Asia/Riyadh'),
        // Default language when the visitor has not chosen one and the browser sends no match: en or ar.
        'locale' => Env::get('APP_LOCALE', 'en'),
        // Opens /install?key=... on a live server (first install and schema updates). At least 32 characters; remove after use.
        'install_key' => (string) Env::get('INSTALL_KEY', ''),
        // Public showcase: one-click demo accounts on the login page, demo data restored every night.
        'demo' => filter_var(Env::get('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),
        // How long a one-click demo sign-in lasts, in hours.
        'demo_session_hours' => (int) Env::get('DEMO_SESSION_HOURS', 12),
        'middleware' => [
            App\Modules\Identity\Http\Middleware\LoadCurrentUser::class,
        ],
    ],

    // Shown in the top bar, footer and contact page; anything left empty is simply not shown.
    'contact' => [
        'phone' => (string) Env::get('CONTACT_PHONE', ''),
        'email' => (string) Env::get('CONTACT_EMAIL', ''),
        'partners_email' => (string) Env::get('CONTACT_PARTNERS_EMAIL', ''),
        'address' => (string) Env::get('CONTACT_ADDRESS', ''),
        'address_ar' => (string) Env::get('CONTACT_ADDRESS_AR', ''),
        'hours' => (string) Env::get('CONTACT_HOURS', ''),
        'social' => array_filter([
            'X' => (string) Env::get('SOCIAL_X', ''),
            'Instagram' => (string) Env::get('SOCIAL_INSTAGRAM', ''),
            'LinkedIn' => (string) Env::get('SOCIAL_LINKEDIN', ''),
        ], static fn (string $url) => str_starts_with($url, 'https://')),
    ],

    'database' => [
        'host' => (string) Env::get('DB_HOST', '127.0.0.1'),
        'port' => (int) Env::get('DB_PORT', 3306),
        'database' => (string) Env::get('DB_DATABASE', 'hotel_booking'),
        'username' => (string) Env::get('DB_USERNAME', 'root'),
        'password' => (string) Env::get('DB_PASSWORD', ''),
        'read_host' => Env::get('DB_READ_HOST') ?: null,
    ],

    'session' => [
        'driver' => Env::get('SESSION_DRIVER', 'file'),
        'lifetime' => (int) Env::get('SESSION_LIFETIME', 120),
        'cookie' => 'nuzul_session',
        'path' => dirname(__DIR__) . '/storage/sessions',
    ],

    'cache' => [
        'driver' => Env::get('CACHE_DRIVER', 'file'),
    ],

    'queue' => [
        'driver' => Env::get('QUEUE_DRIVER', 'sync'),
    ],

    'mail' => [
        'driver' => Env::get('MAIL_DRIVER', 'log'),
        'from' => Env::get('MAIL_FROM', 'no-reply@nuzul.test'),
    ],

    'booking' => [
        'hold_minutes' => (int) Env::get('BOOKING_HOLD_MINUTES', 15),
        'max_nights' => 30,
        'max_advance_days' => 365,
    ],

    'payment' => [
        'sandbox_enabled' => (bool) Env::get('PAYMENT_SANDBOX_ENABLED', false) && Env::get('APP_ENV') !== 'production',
        // Shared secret used to sign sandbox webhooks (any long random string).
        'sandbox_webhook_secret' => (string) Env::get('PAYMENT_WEBHOOK_SECRET', 'local-sandbox-webhook-secret'),
        'paypal' => [
            'client_id' => (string) Env::get('PAYPAL_CLIENT_ID', ''),
            'client_secret' => (string) Env::get('PAYPAL_CLIENT_SECRET', ''),
            'mode' => (string) Env::get('PAYPAL_MODE', 'sandbox'),
            'webhook_id' => (string) Env::get('PAYPAL_WEBHOOK_ID', ''),
        ],
    ],

    'modules' => [
        App\Modules\Identity\IdentityModule::class,
        App\Modules\Hotel\HotelModule::class,
        App\Modules\Destination\DestinationModule::class,
        App\Modules\Booking\BookingModule::class,
        App\Modules\Promotion\PromotionModule::class,
        App\Modules\Review\ReviewModule::class,
        App\Modules\Billing\BillingModule::class,
        App\Modules\Payment\PaymentModule::class,
        App\Modules\Notification\NotificationModule::class,
        App\Modules\Audit\AuditModule::class,
        App\Modules\Integration\IntegrationModule::class,
        App\Modules\Admin\AdminModule::class,
        App\Modules\System\SystemModule::class,
    ],
];
