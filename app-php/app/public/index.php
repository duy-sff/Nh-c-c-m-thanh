<?php

declare(strict_types=1);

// Cho phép PHP built-in server (php -S ... -t public public/index.php) phục vụ thẳng file tĩnh (CSS/JS/ảnh/embed).
if (PHP_SAPI === 'cli-server') {
    $uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $staticFile = __DIR__ . $uriPath;
    if ($uriPath !== '/' && $uriPath !== '/index.php' && is_file($staticFile)) {
        return false;
    }
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/src/bootstrap.php';
require_once $rootDir . '/src/Models/SampleRepository.php';
require_once $rootDir . '/src/Models/CommentModel.php';
require_once $rootDir . '/src/Models/FeedbackModel.php';
require_once $rootDir . '/src/Models/UserModel.php';
require_once $rootDir . '/src/Services/AnalyticsService.php';
require_once $rootDir . '/src/Services/AudioStorageService.php';
require_once $rootDir . '/src/Services/AudioClassifierService.php';
require_once $rootDir . '/src/Controllers/AuthController.php';
require_once $rootDir . '/src/Controllers/WebController.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

$templatesDir = $rootDir . '/templates';
$storage = new StorageManager($rootDir . '/storage');
$samples = new SampleRepository($storage);
$comments = new CommentModel($storage);
$feedback = new FeedbackModel($storage);
$users = new UserModel($storage);
$audioStorage = new AudioStorageService($storage);
$classifier = new AudioClassifierService($storage, $samples);
$analytics = new AnalyticsService($storage);
$auth = new AuthController($users, $templatesDir);

$controller = new WebController(
    $samples,
    $comments,
    $feedback,
    $users,
    $audioStorage,
    $classifier,
    $analytics,
    $auth,
    $templatesDir
);

$route = (string) ($_GET['route'] ?? 'home');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$controller->dispatch($route, $method);
