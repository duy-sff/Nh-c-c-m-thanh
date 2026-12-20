<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__);
require_once $rootDir . '/src/bootstrap.php';
require_once $rootDir . '/src/Models/SampleRepository.php';
require_once $rootDir . '/src/Models/CommentModel.php';
require_once $rootDir . '/src/Models/FeedbackModel.php';
require_once $rootDir . '/src/Models/UserModel.php';
require_once $rootDir . '/src/Controllers/AuthController.php';
require_once $rootDir . '/src/Services/AudioStorageService.php';

$tmpDir = rtrim(sys_get_temp_dir(), '/\\') . '/amsac_php_test_' . bin2hex(random_bytes(4));
$storage = new StorageManager($tmpDir);
$samples = new SampleRepository($storage);
$comments = new CommentModel($storage);
$feedback = new FeedbackModel($storage);
$users = new UserModel($storage);
$audio = new AudioStorageService($storage);

$failed = 0;
$assert = static function (string $name, bool $cond, string $detail) use (&$failed): void {
    echo ($cond ? '[PASS] ' : '[FAIL] ') . $name . ' — ' . $detail . PHP_EOL;
    if (!$cond) {
        $failed++;
    }
};

$pub = $samples->filterPublished();
$groups = $samples->groupByInstrument($pub);
$assert('SampleRepository: seed 9 nhạc cụ chính', count($groups) === 9, 'groups=' . count($groups));

$imagesUnique = count(array_unique(array_column($groups, 'imageUrl'))) === count($groups);
$assert('SampleRepository: mỗi nhạc cụ có ảnh riêng biệt', $imagesUnique, 'unique_images=' . count(array_unique(array_column($groups, 'imageUrl'))));

$allZero = true;
foreach ($pub as $s) {
    if ((int) ($s['playCount'] ?? 0) !== 0 || (int) ($s['downloadCount'] ?? 0) !== 0) {
        $allZero = false;
        break;
    }
}
$assert('SampleRepository: lượt nghe/tải khởi tạo bằng 0', $allZero, 'Không có số liệu giả');

$firstId = (string) ($pub[0]['id'] ?? '');
$emptyStats = $comments->ratingStats($firstId);
$assert('CommentModel: chưa đánh giá trả 0/0.0', $emptyStats['count'] === 0 && $emptyStats['avg'] === 0.0, 'count=' . $emptyStats['count']);

$comments->add([
    'id' => 'cmt_t1',
    'sampleId' => $firstId,
    'authorId' => 'u1',
    'authorName' => 'Tester',
    'rating' => 5,
    'qualityTag' => 'Chuẩn phòng thu',
    'content' => 'Rất rõ nét',
    'status' => 'approved',
    'createdAt' => gmdate('c'),
]);
$afterStats = $comments->ratingStats($firstId);
$assert('CommentModel: tính sao thật sau đánh giá', $afterStats['count'] === 1 && $afterStats['avg'] === 5.0, 'avg=' . $afterStats['avg']);

$fb = $feedback->add('qry_0123456789ab', $firstId, 'Sai họ nhạc cụ', 'Test');
$assert('FeedbackModel: lưu phản hồi kèm query_id', !empty($fb['id']) && count($feedback->all()) === 1, 'id=' . $fb['id']);

$wav = $audio->synthesizeWav('Dây', 440.0, 0.5, 1);
$assert('AudioStorageService: xuất RIFF/WAVE hợp lệ', str_starts_with($wav, 'RIFF') && str_contains(substr($wav, 0, 16), 'WAVE'), 'bytes=' . strlen($wav));

$users->create([
    'id' => 'u_test',
    'displayName' => 'Tester',
    'email' => 'tester@example.com',
    'passwordHash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'role' => 'user',
]);
$found = $users->findByEmail('tester@example.com');
$assert('UserModel: password_hash & password_verify', $found !== null && password_verify('Secret123', (string) ($found['passwordHash'] ?? '')), 'verified');
$assert('UserModel: sanitize ẩn passwordHash', !array_key_exists('passwordHash', $users->sanitize($found ?? [])), 'clean');

$authTest = new AuthController($users, $rootDir . '/templates');
$_SESSION['user'] = ['id' => 'g1', 'role' => 'guest', 'provider' => 'guest'];
$assert('AuthController: Khách bị chặn isRegisteredUser & isAdmin', $authTest->isGuest() && !$authTest->isRegisteredUser() && !$authTest->isAdmin(), 'guest_only');
$_SESSION['user'] = ['id' => 'u1', 'role' => 'user', 'provider' => 'email'];
$assert('AuthController: Người dùng đăng nhập mở khóa tính năng nhưng không là Admin', !$authTest->isGuest() && $authTest->isRegisteredUser() && !$authTest->isAdmin(), 'user_ok');
$_SESSION['user'] = ['id' => 'a1', 'role' => 'admin', 'provider' => 'email'];
$assert('AuthController: Admin có toàn quyền', $authTest->isRegisteredUser() && $authTest->isAdmin(), 'admin_ok');
$_SESSION = [];

$cleanup = static function (string $dir) use (&$cleanup): void {
    if (!is_dir($dir)) {
        return;
    }
    foreach (@scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $p = $dir . '/' . $item;
        is_dir($p) ? $cleanup($p) : @unlink($p);
    }
    @rmdir($dir);
};
$cleanup($tmpDir);

exit($failed === 0 ? 0 : 1);
