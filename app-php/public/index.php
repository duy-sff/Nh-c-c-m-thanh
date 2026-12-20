<?php

declare(strict_types=1);

// Let PHP built-in web server serve static assets directly
if (PHP_SAPI === 'cli-server') {
    $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $candidate = __DIR__ . $uriPath;
    if ($uriPath !== '/' && is_file($candidate)) {
        return false;
    }
}

// Hardened PHP session settings
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
session_start();

// PSR-4 autoloader (works with or without composer install)
$composerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require $composerAutoload;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefix = 'App\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = dirname(__DIR__) . '/src/' . $relative . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

use App\Controllers\AuthController;
use App\Controllers\WebController;
use App\Models\CommentModel;
use App\Models\SampleRepository;
use App\Models\UserModel;
use App\Services\AnalyticsService;
use App\Services\AudioClassifierService;
use App\Services\AudioStorageService;

$rootDir = dirname(__DIR__);
$storageDir = $rootDir . '/storage';
$templatesDir = $rootDir . '/templates';

$samples = new SampleRepository($storageDir);
$comments = new CommentModel($storageDir);
$users = new UserModel($storageDir);
$storage = new AudioStorageService($storageDir);
$classifier = new AudioClassifierService();
$analytics = new AnalyticsService($storageDir);
$auth = new AuthController($users);

$controller = new WebController(
    $samples,
    $comments,
    $users,
    $storage,
    $classifier,
    $analytics,
    $auth,
    $templatesDir
);

$controller->dispatch();
