<?php

declare(strict_types=1);

final class WebController
{
    private SampleRepository $samples;
    private CommentModel $comments;
    private FeedbackModel $feedback;
    private UserModel $users;
    private AudioStorageService $audioStorage;
    private AudioClassifierService $classifier;
    private AnalyticsService $analytics;
    private AuthController $auth;
    private string $templatesDir;

    public function __construct(
        SampleRepository $samples,
        CommentModel $comments,
        FeedbackModel $feedback,
        UserModel $users,
        AudioStorageService $audioStorage,
        AudioClassifierService $classifier,
        AnalyticsService $analytics,
        AuthController $auth,
        string $templatesDir
    ) {
        $this->samples = $samples;
        $this->comments = $comments;
        $this->feedback = $feedback;
        $this->users = $users;
        $this->audioStorage = $audioStorage;
        $this->classifier = $classifier;
        $this->analytics = $analytics;
        $this->auth = $auth;
        $this->templatesDir = $templatesDir;
    }

    public function dispatch(string $route, string $method): void
    {
        if ($route === 'audio') {
            $this->handleAudio();
        }
        if ($route === 'api_samples') {
            $pub = $this->samples->filterPublished();
            AppHelper::jsonResponse([
                'samples' => $pub,
                'groups' => $this->samples->groupByInstrument($pub),
                'csrfToken' => AppHelper::csrfToken(),
            ]);
        }
        if ($route === 'api_ai_recognize' && $method === 'POST') {
            $this->handleApiAiRecognize();
        }
        if ($route === 'api_ai_retry' && $method === 'POST') {
            $this->handleApiAiRetry();
        }
        if ($route === 'api_feedback' && $method === 'POST') {
            $this->handleApiFeedback();
        }
        if ($route === 'logout' && $method === 'POST') {
            $this->auth->handleLogout();
        }
        if ($route === 'login' || $route === 'register') {
            $this->auth->handleAuthPage($route);
        }
        if ($route === 'admin' && !$this->auth->isAdmin()) {
            AppHelper::redirect(AppHelper::url('home'));
        }

        if ($method === 'GET' && in_array($route, ['home', 'library', 'search', 'compare'], true)) {
            $this->analytics->track('visits');
        }

        $flash = null;
        $flashType = 'success';
        if ($method === 'POST') {
            [$flash, $flashType] = $this->handlePostAction($route);
        }

        $user = $this->auth->currentUser();
        $isGuest = $this->auth->isGuest();
        $isRegisteredUser = $this->auth->isRegisteredUser();
        $isAdmin = $this->auth->isAdmin();
        $csrf = AppHelper::csrfToken();
        $published = $this->samples->filterPublished();

        $restrictedRoutes = ['search', 'compare', 'contribute'];
        if (in_array($route, $restrictedRoutes, true) && !$isRegisteredUser) {
            $lockedTitle = match ($route) {
                'search' => 'Nhận diện giai điệu AI',
                'compare' => 'So sánh âm sắc A/B',
                default => 'Đóng góp âm mẫu mới',
            };
            $pageTitle = $lockedTitle;
            $lockedBanner = AppHelper::asset('images/hero_acoustic_studio_1797564713508.jpg');
            ob_start();
            ?>
            <section class="card locked-card">
              <img src="<?= AppHelper::e($lockedBanner) ?>" alt="Phòng thu Âm Sắc Studio" class="locked-banner">
              <div class="locked-body">
                <div class="lock-ico" aria-hidden="true">🔒</div>
                <h1><?= AppHelper::e($lockedTitle) ?> dành cho thành viên đã đăng nhập</h1>
                <p class="muted small" style="max-width:560px;margin:0 auto">
                  <?= $isGuest
                    ? 'Bạn đang dùng tài khoản Khách nên chỉ có quyền xem và nghe kho âm thanh. Vui lòng đăng nhập hoặc đăng ký tài khoản để mở khóa tính năng này.'
                    : 'Tài khoản Khách chỉ được xem và nghe kho âm thanh. Vui lòng đăng nhập hoặc đăng ký tài khoản để dùng Nhận diện AI, So sánh A/B, Đánh giá và Đóng góp.' ?>
                </p>
                <div class="row" style="justify-content:center;margin-top:8px">
                  <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" class="btn btn-dark">Đăng nhập tài khoản</a>
                  <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" class="btn btn-amber">Đăng ký mới</a>
                  <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-out">Mở Kho âm thanh</a>
                </div>
              </div>
            </section>
            <?php
            $contentHtml = (string) ob_get_clean();
            require $this->templatesDir . '/layout.php';
            return;
        }

        switch ($route) {
            case 'library':
                $q = (string) ($_GET['q'] ?? '');
                $famFilter = (string) ($_GET['family'] ?? 'Tất cả');
                $pitchFilter = (string) ($_GET['pitch'] ?? 'Tất cả');
                $groups = $this->samples->groupByInstrument($this->samples->filterPublished($q, $famFilter, $pitchFilter));
                $pitches = $this->samples->listPitches($published);
                $commentsModel = $this->comments;
                $viewFile = $this->templatesDir . '/browse.php';
                $pageTitle = 'Kho âm thanh';
                break;
            case 'search':
                $viewFile = $this->templatesDir . '/search.php';
                $pageTitle = 'Nhận diện AI';
                break;
            case 'compare':
                $allGroups = $this->samples->groupByInstrument($published);
                $viewFile = $this->templatesDir . '/compare.php';
                $pageTitle = 'So sánh A/B';
                break;
            case 'contribute':
                $viewFile = $this->templatesDir . '/contribute.php';
                $pageTitle = 'Đóng góp âm mẫu';
                break;
            case 'admin':
                $snap = $this->analytics->snapshot();
                $totals = $snap['totals'] ?? ['visits' => 0, 'plays' => 0, 'downloads' => 0, 'aiSearches' => 0];
                $daily = $snap['daily'] ?? [];
                $allSamples = $this->samples->all();
                $allComments = $this->comments->all();
                $allFeedback = $this->feedback->all();
                $allUsers = $this->users->allPublic();
                $viewFile = $this->templatesDir . '/admin.php';
                $pageTitle = 'Quản trị hệ thống';
                break;
            case 'home':
            default:
                $route = 'home';
                $viewFile = $this->templatesDir . '/home.php';
                $pageTitle = 'Trang chủ';
                break;
        }

        ob_start();
        require $viewFile;
        $contentHtml = (string) ob_get_clean();

        require $this->templatesDir . '/layout.php';
    }

    private function handleAudio(): void
    {
        $id = (string) ($_GET['id'] ?? '');
        $download = ($_GET['download'] ?? '') === '1';

        if ($id === 'broken-test-sample') {
            AppHelper::jsonResponse(['error' => 'Tệp âm thanh lỗi mô phỏng.'], 404);
        }

        if (str_starts_with($id, 'uploaded-')) {
            $path = $this->audioStorage->resolveUploadedPath($id);
            if ($path === null) {
                http_response_code(404);
                echo 'Không tìm thấy tệp âm thanh.';
                exit;
            }
            $mime = function_exists('mime_content_type') ? (mime_content_type($path) ?: 'audio/wav') : 'audio/wav';
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . (string) filesize($path));
            if ($download) {
                header('Content-Disposition: attachment; filename="' . basename($path) . '"');
                $this->analytics->track('downloads');
            } else {
                $this->analytics->track('plays');
            }
            readfile($path);
            exit;
        }

        if ($download) {
            $this->samples->incrementCounter($id, 'downloadCount');
            $this->analytics->track('downloads');
        } else {
            $this->samples->incrementCounter($id, 'playCount');
            $this->analytics->track('plays');
        }

        $wav = $this->audioStorage->synthesizeWav(
            (string) ($_GET['family'] ?? 'Dây'),
            (float) ($_GET['freq'] ?? 261.63),
            (float) ($_GET['dur'] ?? 2.2),
            (int) ($_GET['variant'] ?? 1)
        );
        header('Content-Type: audio/wav');
        header('Content-Length: ' . (string) strlen($wav));
        if ($download) {
            $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $id) ?: 'sample';
            header('Content-Disposition: attachment; filename="' . $safe . '.wav"');
        }
        echo $wav;
        exit;
    }

    private function handleApiAiRecognize(): void
    {
        if (!$this->auth->isRegisteredUser()) {
            AppHelper::jsonResponse(['error' => 'Tài khoản Khách không có quyền dùng Nhận diện AI. Vui lòng đăng nhập tài khoản.'], 403);
        }
        $body = AppHelper::readJsonBody();
        if (!AppHelper::csrfValid(AppHelper::requestCsrfToken($body))) {
            AppHelper::jsonResponse(['error' => 'Phiên làm việc không hợp lệ (CSRF).'], 403);
        }
        if (empty($body['audioBase64'])) {
            AppHelper::jsonResponse(['error' => 'Thiếu dữ liệu âm thanh để phân tích.'], 400);
        }
        $queryId = '';
        try {
            $query = $this->classifier->createQuery(
                (string) $body['audioBase64'],
                (string) ($body['mimeType'] ?? 'audio/wav'),
                (string) ($body['fileName'] ?? 'sample.wav'),
                (float) ($body['durationSec'] ?? 0)
            );
            $queryId = (string) ($query['queryId'] ?? '');
            if (!empty($query['tooLong'])) {
                AppHelper::jsonResponse([
                    'queryId' => $queryId,
                    'error' => 'Tệp âm thanh vượt quá 5 giây. Vui lòng cắt ngắn đoạn nốt đơn.',
                ], 400);
            }
            $result = $this->classifier->classifyQuery($query);
            $this->analytics->track('aiSearches');
            AppHelper::jsonResponse($result);
        } catch (Throwable $ex) {
            AppHelper::jsonResponse(['error' => $ex->getMessage(), 'queryId' => $queryId], 502);
        }
    }

    private function handleApiAiRetry(): void
    {
        if (!$this->auth->isRegisteredUser()) {
            AppHelper::jsonResponse(['error' => 'Tài khoản Khách không có quyền dùng Nhận diện AI. Vui lòng đăng nhập tài khoản.'], 403);
        }
        $body = AppHelper::readJsonBody();
        if (!AppHelper::csrfValid(AppHelper::requestCsrfToken($body))) {
            AppHelper::jsonResponse(['error' => 'Phiên làm việc không hợp lệ (CSRF).'], 403);
        }
        $queryId = trim((string) ($body['query_id'] ?? ''));
        $query = $this->classifier->loadQuery($queryId);
        if ($query === null) {
            AppHelper::jsonResponse(['error' => 'Không tìm thấy truy vấn đã lưu (query_id không hợp lệ hoặc đã hết hạn).'], 404);
        }
        try {
            $result = $this->classifier->classifyQuery($query);
            $this->analytics->track('aiSearches');
            AppHelper::jsonResponse($result);
        } catch (Throwable $ex) {
            AppHelper::jsonResponse(['error' => $ex->getMessage(), 'queryId' => $queryId], 502);
        }
    }

    private function handleApiFeedback(): void
    {
        if (!$this->auth->isRegisteredUser()) {
            AppHelper::jsonResponse(['error' => 'Vui lòng đăng nhập tài khoản để gửi phản hồi kết quả AI.'], 403);
        }
        $body = AppHelper::readJsonBody();
        if (!AppHelper::csrfValid(AppHelper::requestCsrfToken($body))) {
            AppHelper::jsonResponse(['error' => 'Phiên làm việc không hợp lệ (CSRF).'], 403);
        }
        $queryId = trim((string) ($body['query_id'] ?? ''));
        $sampleId = trim((string) ($body['sample_id'] ?? ''));
        $reason = trim((string) ($body['reason'] ?? 'Sai họ nhạc cụ'));
        $note = trim((string) ($body['note'] ?? ''));
        if ($queryId === '' || $sampleId === '') {
            AppHelper::jsonResponse(['error' => 'Thiếu query_id hoặc sample_id khi gửi phản hồi.'], 400);
        }
        $user = $this->auth->currentUser();
        $fb = $this->feedback->add($queryId, $sampleId, $reason, $note, (string) ($user['displayName'] ?? 'Khách'));
        AppHelper::jsonResponse(['ok' => true, 'feedback' => $fb], 201);
    }

    private function handlePostAction(string $route): array
    {
        if (!AppHelper::csrfValid($_POST['csrf_token'] ?? null)) {
            return ['Phiên làm việc không hợp lệ (CSRF).', 'error'];
        }
        $action = (string) ($_POST['action'] ?? '');
        $user = $this->auth->currentUser();
        $isAdmin = $this->auth->isAdmin();

        if ($action === 'submit_comment') {
            if (!$this->auth->isRegisteredUser()) {
                return ['Tài khoản Khách chỉ được xem và nghe. Vui lòng đăng nhập tài khoản để đánh giá.', 'error'];
            }
            $sampleId = trim((string) ($_POST['sample_id'] ?? ''));
            $content = trim((string) ($_POST['content'] ?? ''));
            $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
            $tag = (string) ($_POST['quality_tag'] ?? AppConfig::QUALITY_TAGS[0]);
            if (!in_array($tag, AppConfig::QUALITY_TAGS, true)) {
                $tag = AppConfig::QUALITY_TAGS[0];
            }
            if ($sampleId === '' || $content === '') {
                return ['Vui lòng nhập nhận xét trước khi gửi.', 'error'];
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
            return ['Đã ghi nhận đánh giá chất lượng âm thanh của bạn.', 'success'];
        }

        if ($action === 'create_sample' && ($route === 'contribute' || ($route === 'admin' && $isAdmin))) {
            if (!$this->auth->isRegisteredUser()) {
                return ['Tài khoản Khách không có quyền đóng góp mẫu. Vui lòng đăng nhập tài khoản.', 'error'];
            }
            try {
                $title = trim((string) ($_POST['title'] ?? ''));
                $inst = trim((string) ($_POST['instrument_name'] ?? ''));
                $fam = (string) ($_POST['family'] ?? 'Dây');
                if (!in_array($fam, AppConfig::FAMILIES, true)) {
                    $fam = 'Dây';
                }
                $pitch = trim((string) ($_POST['pitch'] ?? 'C4'));
                $freq = max(20.0, min(8000.0, (float) ($_POST['frequency_hz'] ?? 261.63)));
                $source = trim((string) ($_POST['source'] ?? 'Đóng góp cộng đồng'));
                $license = trim((string) ($_POST['license'] ?? 'CC BY 4.0'));
                if ($title === '' || $inst === '') {
                    throw new RuntimeException('Vui lòng nhập tên mẫu và tên nhạc cụ.');
                }
                $id = 'smp_' . bin2hex(random_bytes(5));
                $slug = AppHelper::slugify($inst);
                $audioUrl = AppHelper::url('audio', [
                    'id' => $id,
                    'family' => $fam,
                    'freq' => (string) $freq,
                    'dur' => '2.2',
                    'variant' => '1',
                ]);
                if (!empty($_FILES['audio_file']) && ($_FILES['audio_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $audioUrl = $this->audioStorage->saveUploadedFile($_FILES['audio_file']);
                }
                $this->samples->add([
                    'id' => $id,
                    'instrumentSlug' => $slug,
                    'title' => mb_substr($title, 0, 100),
                    'instrumentName' => mb_substr($inst, 0, 80),
                    'family' => $fam,
                    'pitch' => mb_substr($pitch, 0, 16),
                    'frequencyHz' => $freq,
                    'durationSec' => 2.2,
                    'audioUrl' => $audioUrl,
                    'imageUrl' => SampleRepository::imageForInstrument($slug, $fam),
                    'source' => mb_substr($source, 0, 150),
                    'license' => mb_substr($license, 0, 80),
                    'status' => $isAdmin ? 'published' : 'pending',
                    'uploaderId' => (string) ($user['id'] ?? 'user'),
                    'uploaderName' => (string) ($user['displayName'] ?? 'Thành viên'),
                    'playCount' => 0,
                    'downloadCount' => 0,
                    'indexed' => $isAdmin,
                    'createdAt' => gmdate('c'),
                ]);
                return [$isAdmin ? 'Đã thêm và công bố mẫu mới.' : 'Đã gửi mẫu đóng góp, chờ Admin kiểm duyệt.', 'success'];
            } catch (Throwable $ex) {
                return [$ex->getMessage(), 'error'];
            }
        }

        if ($route === 'admin' && $isAdmin) {
            if ($action === 'update_sample') {
                $sid = (string) ($_POST['sample_id'] ?? '');
                $fam = (string) ($_POST['family'] ?? 'Dây');
                if (!in_array($fam, AppConfig::FAMILIES, true)) {
                    $fam = 'Dây';
                }
                $inst = mb_substr(trim((string) ($_POST['instrument_name'] ?? '')), 0, 80);
                $slug = AppHelper::slugify($inst);
                $this->samples->update($sid, [
                    'title' => mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 100),
                    'instrumentName' => $inst,
                    'instrumentSlug' => $slug,
                    'family' => $fam,
                    'pitch' => mb_substr(trim((string) ($_POST['pitch'] ?? 'C4')), 0, 16),
                    'license' => mb_substr(trim((string) ($_POST['license'] ?? 'CC BY 4.0')), 0, 80),
                ]);
                return ['Đã cập nhật nhãn mẫu âm thanh.', 'success'];
            }
            if ($action === 'sample_status') {
                $sid = (string) ($_POST['sample_id'] ?? '');
                $st = (string) ($_POST['status'] ?? 'published');
                if (in_array($st, AppConfig::ALLOWED_SAMPLE_STATUS, true)) {
                    $this->samples->update($sid, ['status' => $st, 'indexed' => $st === 'published']);
                    return ['Đã cập nhật trạng thái công bố của mẫu.', 'success'];
                }
            }
            if ($action === 'delete_sample') {
                $this->samples->delete((string) ($_POST['sample_id'] ?? ''));
                return ['Đã xóa mẫu khỏi kho.', 'success'];
            }
            if ($action === 'rebuild_index') {
                $cnt = $this->samples->rebuildIndex();
                return ["Đã cập nhật danh sách tìm kiếm ({$cnt} mẫu công bố).", 'success'];
            }
            if ($action === 'comment_status') {
                $this->comments->updateStatus((string) ($_POST['comment_id'] ?? ''), (string) ($_POST['status'] ?? 'hidden'));
                return ['Đã cập nhật trạng thái bình luận.', 'success'];
            }
            if ($action === 'delete_comment') {
                $this->comments->delete((string) ($_POST['comment_id'] ?? ''));
                return ['Đã xóa bình luận.', 'success'];
            }
            if ($action === 'feedback_status') {
                $this->feedback->updateStatus((string) ($_POST['feedback_id'] ?? ''), (string) ($_POST['status'] ?? 'resolved'));
                return ['Đã cập nhật trạng thái phản hồi AI.', 'success'];
            }
            if ($action === 'delete_feedback') {
                $this->feedback->delete((string) ($_POST['feedback_id'] ?? ''));
                return ['Đã xóa phản hồi AI.', 'success'];
            }
            if ($action === 'user_role') {
                $this->users->updateRole((string) ($_POST['user_id'] ?? ''), (string) ($_POST['role'] ?? 'user'));
                return ['Đã cập nhật phân quyền tài khoản.', 'success'];
            }
        }

        return [null, 'success'];
    }
}
