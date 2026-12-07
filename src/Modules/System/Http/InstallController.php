<?php

declare(strict_types=1);

namespace App\Modules\System\Http;

use App\Core\Config;
use App\Core\Database\Connection;
use App\Core\Database\Migrator;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Validation\ValidationException;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Identity\Application\PasswordHasher;
use App\Modules\Identity\Application\UserRepository;
use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Http\AuthController;
use App\Modules\System\Database\DemoSeeder;
use PDO;
use Throwable;

/**
 * Setup screen for machines without shell access (XAMPP, shared hosting such as Hostinger).
 *
 * - On a local machine (APP_ENV=local, opened from 127.0.0.1) it works as before.
 * - On a live server it opens only at /install?key=INSTALL_KEY (32+ characters, set in .env).
 *   The first install creates the platform admin with the password typed here; the optional
 *   demo catalog gets demo accounts with random passwords, so nobody can sign in with them.
 * - Once the site has users and no schema update is waiting, the page answers 404.
 */
final class InstallController
{
    public function __construct(
        private readonly Config $config,
        private readonly Connection $db,
        private readonly Migrator $migrator,
        private readonly DemoSeeder $seeder,
        private readonly View $view,
        private readonly Validator $validator,
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
    ) {
    }

    public function show(Request $request): Response
    {
        $local = $this->guard($request);

        return Response::html($this->view->render('install', $this->viewData($request, $local)));
    }

    public function run(Request $request): Response
    {
        $local = $this->guard($request);
        $installed = $this->isInstalled();
        $admin = null;

        if (!$installed && !$local) {
            $admin = $this->validator->validate($request->all(), [
                'admin_name' => 'required|string|max:120',
                'admin_email' => 'required|email|max:190',
                'admin_password' => AuthController::PASSWORD_RULE . '|confirmed',
            ], url('/install') . '?key=' . rawurlencode($request->string('key')), [
                'admin_name' => __('Your name'), 'admin_email' => __('Email'), 'admin_password' => __('Password'),
            ]);
        }

        $log = [];
        try {
            if ($local) {
                $this->createDatabase();
                $log[] = 'Database "' . $this->config->get('database.database') . '" is ready.';
            }
            $applied = $this->migrator->migrate();
            $log[] = count($applied) . ' migration(s) applied.';

            if (!$installed && $local && $request->input('demo') === '1') {
                $log[] = $this->seeder->run();
            }
            if ($admin !== null) {
                $this->users->create($admin['admin_name'], strtolower($admin['admin_email']), null, $this->hasher->hash($admin['admin_password']), User::ROLE_PLATFORM_ADMIN);
                $log[] = __('Platform admin :email created.', ['email' => strtolower($admin['admin_email'])]);
                if ($request->input('demo') === '1') {
                    $log[] = $this->seeder->runForShowcase();
                }
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            $message = $local || (bool) $this->config->get('app.debug') ? $e->getMessage() : __('The installer could not finish. Check the DB_* values in .env and the error log in storage/logs.');

            return Response::html($this->view->render('install', ['log' => $log, 'error' => $message] + $this->viewData($request, $local)), 500);
        }

        return Response::html($this->view->render('install', ['log' => $log, 'error' => null] + $this->viewData($request, $local)));
    }

    /** @return bool true for a local machine, false for a live server opened with the key */
    private function guard(Request $request): bool
    {
        $local = $this->config->get('app.env') === 'local' && in_array($request->ip(), ['127.0.0.1', '::1'], true);
        $key = (string) $this->config->get('app.install_key');
        $keyed = strlen($key) >= 32 && hash_equals($key, $request->string('key'));

        // Open for a first install, or on an installed site that has migrations to apply.
        if ((!$local && !$keyed) || ($this->isInstalled() && $this->migrator->pendingNames() === [])) {
            throw HttpException::notFound();
        }

        return $local;
    }

    /** @return array<string, mixed> */
    private function viewData(Request $request, bool $local): array
    {
        $installed = $this->isInstalled();

        return [
            'log' => null,
            'error' => null,
            'local' => $local,
            'key' => $request->string('key'),
            'updates' => $installed ? count($this->migrator->pendingNames()) : 0,
            'installed' => $installed,
            'checks' => $this->requirements(),
        ];
    }

    /** @return list<array{0: string, 1: bool}> what the server needs, so a missing piece shows before installing */
    private function requirements(): array
    {
        $root = dirname(__DIR__, 4);
        $checks = [['PHP 8.1+ (' . PHP_VERSION . ')', PHP_VERSION_ID >= 80100]];
        foreach (['pdo_mysql', 'mbstring', 'curl', 'json'] as $extension) {
            $checks[] = ['PHP extension: ' . $extension, extension_loaded($extension)];
        }
        foreach (['storage/cache', 'storage/logs', 'storage/sessions', 'public/uploads'] as $dir) {
            $checks[] = ['Writable: ' . $dir, is_dir($root . '/' . $dir) && is_writable($root . '/' . $dir)];
        }
        $checks[] = ['.env with APP_URL', (string) $this->config->get('app.url') !== ''];

        return $checks;
    }

    private function isInstalled(): bool
    {
        try {
            return (int) $this->db->scalar('SELECT COUNT(*) FROM users') > 0;
        } catch (Throwable) {
            return false; // database or table missing → not installed yet
        }
    }

    private function createDatabase(): void
    {
        $c = $this->config->get('database');
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port']),
            $c['username'],
            $c['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        $name = str_replace('`', '', (string) $c['database']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}
