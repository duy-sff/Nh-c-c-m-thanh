<?php

declare(strict_types=1);

// Standalone CLI test runner: php app-php/tests/SampleRepositoryTest.php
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

use App\Models\CommentModel;
use App\Models\SampleRepository;
use App\Models\UserModel;

$tmpStorage = sys_get_temp_dir() . '/amsac_php_test_' . bin2hex(random_bytes(4));
mkdir($tmpStorage, 0775, true);

try {
    $repo = new SampleRepository($tmpStorage);
    $all = $repo->getAll();
    if (count($all) < 40) {
        throw new RuntimeException('Expected at least 40 curated multi-note samples.');
    }

    foreach ($all as $s) {
        if ((int) ($s['playCount'] ?? -1) !== 0 || (int) ($s['downloadCount'] ?? -1) !== 0) {
            throw new RuntimeException('Initial counters must strictly start at 0.');
        }
    }

    $groups = $repo->groupByInstrument($repo->filterPublished($all));
    if (count($groups) !== 9) {
        throw new RuntimeException('Expected 9 main instrument groups, got ' . count($groups));
    }

    $comments = new CommentModel($tmpStorage);
    $emptyStats = $comments->computeStatsForSample($all[0]['id']);
    if ($emptyStats['count'] !== 0 || $emptyStats['average'] !== 0.0) {
        throw new RuntimeException('Empty comments must produce 0 rating.');
    }
    $comments->add([
        'id' => 'cmt_test_1',
        'sampleId' => $all[0]['id'],
        'authorId' => 'u1',
        'authorName' => 'Tester',
        'rating' => 5,
        'qualityTag' => 'Chuẩn phòng thu',
        'content' => 'Âm rõ nét',
        'status' => 'approved',
    ]);
    $afterStats = $comments->computeStatsForSample($all[0]['id']);
    if ($afterStats['count'] !== 1 || $afterStats['average'] !== 5.0) {
        throw new RuntimeException('Rating stats should update immediately after real comment.');
    }

    $users = new UserModel($tmpStorage);
    $users->register('Nguyễn An', 'an@example.com', 'MatKhau123!', 'Dây', 'user', 'email');
    if ($users->verifyCredentials('an@example.com', 'SaiMatKhau') !== null) {
        throw new RuntimeException('Wrong password must be rejected.');
    }
    $verified = $users->verifyCredentials('an@example.com', 'MatKhau123!');
    if ($verified === null || isset($verified['passwordHash'])) {
        throw new RuntimeException('Correct password must authenticate and strip passwordHash.');
    }

    echo "PASS: SampleRepository, CommentModel, and UserModel tests passed.\n";
} finally {
    // Cleanup temp test folder
    foreach (['samples.json', 'comments.json', 'users.json'] as $f) {
        @unlink($tmpStorage . '/data/' . $f);
    }
    @rmdir($tmpStorage . '/data');
    @rmdir($tmpStorage);
}
