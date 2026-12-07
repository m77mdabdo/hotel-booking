<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/autoload.php';

// Tests never read the developer's .env: everything comes from phpunit.xml / CI environment.
date_default_timezone_set('Asia/Riyadh');
