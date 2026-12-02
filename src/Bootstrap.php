<?php
/**
 * Application Bootstrap - Autoloads Helpers, Middleware, Models, Services, Controllers
 */

declare(strict_types=1);

$appConfig = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($appConfig['timezone']);

require_once dirname(__DIR__) . '/config/database.php';

spl_autoload_register(static function (string $className): void {
    $folders = [
        'Helpers',
        'Middleware',
        'Models',
        'Services',
        'Controllers',
    ];
    foreach ($folders as $folder) {
        $file = __DIR__ . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . $className . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

Security::startSession($appConfig);
