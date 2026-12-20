<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\CommentModel;
use App\Models\SampleRepository;
use App\Models\UserModel;
use App\Services\AnalyticsService;
use App\Services\AudioClassifierService;
use App\Services\AudioStorageService;

/**
 * WebController (app-php/src/Controllers/WebController.php)
 * Central MVC dispatcher for all HTML pages, standalone Auth pages, API JSON endpoints, and audio streaming.
 */
class WebController
{
    public function __construct(
        private SampleRepository $samples,
        private CommentModel $comments,
        private UserModel $users,
        private AudioStorageService $storage,
        private AudioClassifierService $classifier,
        private AnalyticsService $analytics,
        private AuthController $auth,
        private string $templatesDir
    ) {
    }

    public function dispatch(): void
    {
        $route = (string) ($_GET['route'] ?? 'home');
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        // Standalone binary/JSON routes
        if ($route === 'audio') {
            $this->serveAudio();
            return;
        }
        if ($route === 'api_samples') {
            $this->serveApiSamples();
            return;
        }
        if ($route === 'api_ai_recognize' && $method === 'POST') {
            $this->handleApiRecognize();
            return;
        }
        if ($route === 'logout' && $method === 'POST') {
            if ($this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $this->auth->handleLogout();
            }
            $this->redirect('/?route=home');
            return;
        }

        // Track page visits once per GET view
        if ($method === 'GET' && in_array($route, ['home', 'library', 'search', 'compare'], true)) {
            $this->analytics->track('visits');
        }

        // Standalone full-screen Login / Register pages (outside main layout.php)
        if ($route === 'login' || $route === 'register') {
            $this->handleAuthPage($route, $method);
            return;
        }

        // Strictly gate Admin page to authenticated admin role
        if ($route === 'admin' && !$this->auth->isAdmin()) {
            $this->redirect('/?route=home');
            return;
        }

        // Process page POST mutations
        $flash = null;
        $flashType = 'success';
        if ($method === 'POST') {
            $result = $this->handlePostAction($route);
            $flash = $result['message'];
            $flashType = $result['ok'] ? 'success' : 'error';
        }

        $this->renderMainLayout($route, $flash, $flashType);
    }

    private function handleAuthPage(string $mode, string $method): void
    {
        $error = null;
        if ($method === 'POST') {
            $action = (string) ($_POST['action'] ?? $mode);
            if ($action === 'register') {
                $res = $this->auth->handleRegister($_POST);
            } elseif ($action === 'guest') {
                $res = $this->auth->handleGuestLogin($_POST);
            } else {
                $res = $this->auth->handleLogin($_POST);
            }

            if ($res['ok']) {
                $this->redirect('/?route=home');
                return;
            }
            $error = $res['error'] ?? 'Đăng nhập chưa thành công.';
        }

        $csrfToken = $this->auth->getCsrfToken();
        $hasAdmin = $this->users->countAdmins() > 0;
        $authMode = $mode;
        require $this->templatesDir . '/auth.php';
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function handlePostAction(string $route): array
    {
        if (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Phiên làm việc không hợp lệ (CSRF). Vui lòng tải lại trang.'];
        }

        $user = $this->auth->currentUser();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'submit_comment') {
            if (!$user) {
                return ['ok' => false, 'message' => 'Vui lòng đăng nhập trước khi gửi đánh giá chất lượng âm thanh.'];
            }
            $sampleId = trim((string) ($_POST['sample_id'] ?? ''));
            $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
            $tag = (string) ($_POST['quality_tag'] ?? 'Chuẩn phòng thu');
            if (!in_array($tag, CommentModel::QUALITY_TAGS, true)) {
                $tag = 'Chuẩn phòng thu';
            }
            $content = trim((string) ($_POST['content'] ?? ''));
            if ($sampleId === '' || $content === '') {
                return ['ok' => false, 'message' => 'Vui lòng nhập nội dung nhận xét trước khi gửi.'];
            }
            $this->comments->add([
                'id' => 'cmt_' . bin2hex(random_bytes(5)),
                'sampleId' => $sampleId,
                'authorId' => (string) ($user['id'] ?? 'user'),
                'authorName' => (string) ($user['displayName'] ?? 'Thành viên'),
                'rating' => $rating,
                'qualityTag' => $tag,
                'content' => mb_substr($content, 0, 500),
                'status' => 'approved',
                'createdAt' => gmdate('c'),
            ]);
            return ['ok' => true, 'message' => 'Đã ghi nhận đánh giá chất lượng âm thanh của bạn.'];
        }

        if ($route === 'contribute' && $action === 'create_sample') {
            if (!$user) {
                return ['ok' => false, 'message' => 'Vui lòng đăng nhập để đóng góp âm mẫu.'];
            }
            try {
                $title = trim((string) ($_POST['title'] ?? ''));
                $instrument = trim((string) ($_POST['instrument_name'] ?? ''));
                $family = (string) ($_POST['family'] ?? 'Dây');
                if (!in_array($family, SampleRepository::FAMILIES, true)) {
                    $family = 'Dây';
                }
                $pitch = trim((string) ($_POST['pitch'] ?? 'C4'));
                $freq = max(20.0, min(8000.0, (float) ($_POST['frequency_hz'] ?? 261.63)));
                $source = trim((string) ($_POST['source'] ?? 'Đóng góp cộng đồng'));
                $license = trim((string) ($_POST['license'] ?? 'CC BY 4.0'));

                if ($title === '' || $instrument === '') {
                    return ['ok' => false, 'message' => 'Vui lòng nhập đầy đủ tên mẫu và tên nhạc cụ.'];
                }

                $audioUrl = '/?route=audio&id=' . rawurlencode('custom-' . time())
                    . '&family=' . rawurlencode($family)
                    . '&freq=' . rawurlencode((string) $freq)
                    . '&dur=2.2&variant=1';

                if (!empty($_FILES['audio_file']) && ($_FILES['audio_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $saved = $this->storage->saveUploadedFile($_FILES['audio_file']);
                    $audioUrl = $saved['audioUrl'];
                }

                $isAdmin = $this->auth->isAdmin();
                $id = 'smp_' . bin2hex(random_bytes(5));
                $this->samples->create([
                    'id' => $id,
                    'title' => mb_substr($title, 0, 100),
                    'instrumentName' => mb_substr($instrument, 0, 80),
                    'family' => $family,
                    'pitch' => mb_substr($pitch, 0, 16),
                    'frequencyHz' => $freq,
                    'durationSec' => 2.2,
                    'audioUrl' => $audioUrl,
                    'source' => mb_substr($source, 0, 150),
                    'license' => mb_substr($license, 0, 80),
                    'image' => '',
                    'status' => $isAdmin ? 'published' : 'pending',
                    'uploaderId' => (string) ($user['id'] ?? 'user'),
                    'uploaderName' => (string) ($user['displayName'] ?? 'Thành viên'),
                    'playCount' => 0,
                    'downloadCount' => 0,
                    'indexed' => $isAdmin,
                ]);
                return [
                    'ok' => true,
                    'message' => $isAdmin
                        ? 'Đã thêm mẫu âm thanh mới và xuất bản ngay.'
                        : 'Đã gửi mẫu đóng góp thành công, đang chờ Admin kiểm duyệt.',
                ];
            } catch (\Throwable $e) {
                return ['ok' => false, 'message' => $e->getMessage()];
            }
        }

        if ($route === 'admin' && $this->auth->isAdmin()) {
            if ($action === 'sample_status') {
                $id = (string) ($_POST['sample_id'] ?? '');
                $status = (string) ($_POST['status'] ?? 'published');
                if (in_array($status, ['published', 'unpublished', 'rejected', 'pending'], true)) {
                    $this->samples->update($id, ['status' => $status, 'indexed' => $status === 'published']);
                    return ['ok' => true, 'message' => 'Đã cập nhật trạng thái mẫu âm thanh.'];
                }
            }
            if ($action === 'delete_sample') {
                $this->samples->delete((string) ($_POST['sample_id'] ?? ''));
                return ['ok' => true, 'message' => 'Đã xóa mẫu âm thanh khỏi kho.'];
            }
            if ($action === 'rebuild_index') {
                $count = $this->samples->rebuildIndex();
                return ['ok' => true, 'message' => "Đã đồng bộ chỉ mục tìm kiếm ({$count} mẫu đang công bố)."];
            }
            if ($action === 'comment_status') {
                $this->comments->updateStatus((string) ($_POST['comment_id'] ?? ''), (string) ($_POST['status'] ?? 'hidden'));
                return ['ok' => true, 'message' => 'Đã cập nhật trạng thái bình luận.'];
            }
            if ($action === 'delete_comment') {
                $this->comments->delete((string) ($_POST['comment_id'] ?? ''));
                return ['ok' => true, 'message' => 'Đã xóa bình luận.'];
            }
            if ($action === 'user_role') {
                $this->users->updateRole((string) ($_POST['user_id'] ?? ''), (string) ($_POST['role'] ?? 'user'));
                return ['ok' => true, 'message' => 'Đã cập nhật phân quyền người dùng.'];
            }
        }

        return ['ok' => false, 'message' => 'Thao tác không hợp lệ hoặc bạn không đủ quyền.'];
    }

    private function renderMainLayout(string $route, ?string $flash, string $flashType): void
    {
        $user = $this->auth->currentUser();
        $isAdmin = $this->auth->isAdmin();
        $csrfToken = $this->auth->getCsrfToken();

        $navItems = [
            ['id' => 'home', 'label' => 'Trang chủ'],
            ['id' => 'library', 'label' => 'Kho âm thanh'],
            ['id' => 'search', 'label' => 'Nhận diện AI'],
            ['id' => 'compare', 'label' => 'So sánh A/B'],
            $isAdmin
                ? ['id' => 'admin', 'label' => 'Quản trị']
                : ['id' => 'contribute', 'label' => 'Đóng góp'],
        ];

        $allSamples = $this->samples->getAll();
        $publishedSamples = $this->samples->filterPublished($allSamples);
        $searchTerm = (string) ($_GET['q'] ?? '');
        $familyFilter = (string) ($_GET['family'] ?? 'Tất cả');
        $pitchFilter = (string) ($_GET['pitch'] ?? 'Tất cả');

        $filteredSamples = $this->samples->filterPublished($allSamples, $searchTerm, $familyFilter, $pitchFilter);
        $instrumentGroups = $this->samples->groupByInstrument($filteredSamples);
        $availablePitches = $this->samples->listAvailablePitches($publishedSamples);
        $commentsModel = $this->comments;
        $analyticsSummary = $this->analytics->getSummary();
        $allComments = $this->comments->getAll();
        $allUsers = array_map([$this->users, 'sanitizePublic'], $this->users->getAll());

        $pageTemplate = match ($route) {
            'library' => 'browse.php',
            'search' => 'search.php',
            'compare' => 'compare.php',
            'contribute' => 'contribute.php',
            'admin' => 'admin.php',
            default => 'home.php',
        };

        $pageFile = $this->templatesDir . '/' . $pageTemplate;
        require $this->templatesDir . '/layout.php';
    }

    private function serveAudio(): void
    {
        $id = (string) ($_GET['id'] ?? '');
        $download = ($_GET['download'] ?? '') === '1';

        if ($id === 'broken-test-sample') {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Tệp âm thanh lỗi mô phỏng.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (str_starts_with($id, 'uploaded-')) {
            $path = $this->storage->resolveSafeUploadedPath($id);
            if ($path === null) {
                http_response_code(404);
                echo 'Không tìm thấy tệp âm thanh.';
                return;
            }
            $mime = mime_content_type($path) ?: 'audio/wav';
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . (string) filesize($path));
            if ($download) {
                header('Content-Disposition: attachment; filename="' . basename($path) . '"');
            }
            readfile($path);
            return;
        }

        $family = (string) ($_GET['family'] ?? 'Dây');
        $freq = (float) ($_GET['freq'] ?? 261.63);
        $dur = (float) ($_GET['dur'] ?? 2.2);
        $variant = (int) ($_GET['variant'] ?? 1);

        if ($download) {
            $this->samples->incrementCounter($id, 'downloadCount');
            $this->analytics->track('downloads');
        } else {
            $this->samples->incrementCounter($id, 'playCount');
            $this->analytics->track('plays');
        }

        $wav = $this->storage->synthesizeWav($family, $freq, $dur, $variant);
        header('Content-Type: audio/wav');
        header('Content-Length: ' . (string) strlen($wav));
        if ($download) {
            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $id) ?: 'sample';
            header('Content-Disposition: attachment; filename="' . $safeName . '.wav"');
        }
        echo $wav;
    }

    private function serveApiSamples(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $published = $this->samples->filterPublished($this->samples->getAll());
        echo json_encode([
            'samples' => $published,
            'groups' => $this->samples->groupByInstrument($published),
        ], JSON_UNESCAPED_UNICODE);
    }

    private function handleApiRecognize(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $raw = file_get_contents('php://input');
            $body = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($body) || empty($body['audioBase64'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Thiếu dữ liệu âm thanh để phân tích.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            $result = $this->classifier->recognize(
                (string) $body['audioBase64'],
                (string) ($body['mimeType'] ?? 'audio/wav'),
                (string) ($body['fileName'] ?? 'sample.wav'),
                $this->samples->getAll()
            );
            $this->analytics->track('aiSearches');
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(502);
            echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
    }
}
