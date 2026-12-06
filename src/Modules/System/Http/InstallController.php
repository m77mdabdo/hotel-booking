<?php

declare(strict_types=1);

namespace App\Modules\System\Http;

use App\Core\Config;
use App\Core\Database\Connection;
use App\Core\Database\Migrator;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\View;
use App\Modules\System\Database\DemoSeeder;
use PDO;
use Throwable;

/**
 * One-time local installer (like a CMS setup screen) for machines without shell access to PHP.
 * Available only when APP_ENV=local, only from the same machine, and only until the first user exists.
 */
final class InstallController
{
    public function __construct(
        private readonly Config $config,
        private readonly Connection $db,
        private readonly Migrator $migrator,
        private readonly DemoSeeder $seeder,
        private readonly View $view,
    ) {
    }

    public function show(Request $request): Response
    {
        $this->guard($request);

        return Response::html($this->view->render('install', [
            'log' => null,
            'error' => null,
            'updates' => $this->isInstalled() ? count($this->migrator->pendingNames()) : 0,
        ]));
    }

    public function run(Request $request): Response
    {
        $this->guard($request);
        $log = [];
        $installed = $this->isInstalled();

        try {
            $this->createDatabase();
            $log[] = 'Database "' . $this->config->get('database.database') . '" is ready.';
            $applied = $this->migrator->migrate();
            $log[] = count($applied) . ' migration(s) applied.';
            if (!$installed && $request->input('demo') === '1') {
                $log[] = $this->seeder->run();
            }
        } catch (Throwable $e) {
            return Response::html($this->view->render('install', ['log' => $log, 'error' => $e->getMessage(), 'updates' => 0]), 500);
        }

        return Response::html($this->view->render('install', ['log' => $log, 'error' => null, 'updates' => 0]));
    }

    private function guard(Request $request): void
    {
        $isLocal = $this->config->get('app.env') === 'local'
            && in_array($request->ip(), ['127.0.0.1', '::1'], true);

        // Open for a first install, or on an installed local site that has migrations to apply.
        if (!$isLocal || ($this->isInstalled() && $this->migrator->pendingNames() === [])) {
            throw HttpException::notFound();
        }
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
