<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
putenv('APP_ENV=test');

if (is_file(dirname(__DIR__) . '/.env')) {
	(new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
} elseif (is_file(dirname(__DIR__) . '/.env.test')) {
	(new Dotenv())->load(dirname(__DIR__) . '/.env.test');
}

if ($_SERVER['APP_DEBUG'] ?? false) {
	umask(0000);
}
