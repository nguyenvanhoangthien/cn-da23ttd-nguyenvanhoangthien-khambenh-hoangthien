<?php
require_once __DIR__ . '/../includes/url.php';

/**
 * Base Controller
 * Cung cấp các tiện ích dùng chung cho tất cả controller:
 * - render() : load view với data
 * - redirect(): chuyển trang
 * - guard()   : kiểm tra quyền truy cập
 */
abstract class Controller
{
    // ─── Render view ────────────────────────────────────────────────────────

    /**
     * Render một view file với layout wrapper.
     *
     * @param string $view     Đường dẫn view trong app/views/ (VD: 'patient/dashboard')
     * @param array  $data     Dữ liệu truyền vào view (mỗi key thành 1 biến)
     * @param string $layout   Layout sử dụng: 'patient' | 'doctor' | 'admin' | 'none'
     */
    protected function render(string $view, array $data = [], string $layout = 'patient'): void
    {
        // Giải nén $data thành biến cục bộ
        extract($data, EXTR_SKIP);

        $viewFile = __DIR__ . '/../app/views/' . $view . '.php';
        if (!file_exists($viewFile)) {
            die("View không tồn tại: $view");
        }

        if ($layout === 'none') {
            ob_start();
            require $viewFile;
            echo medbookRewriteRenderedUrls((string)ob_get_clean());
            return;
        }

        $layoutFile = __DIR__ . '/../app/views/layouts/' . $layout . '.php';
        if (!file_exists($layoutFile)) {
            die("Layout không tồn tại: $layout");
        }

        // Capture nội dung view
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // Render layout (layout có biến $content để nhúng vào)
        ob_start();
        require $layoutFile;
        echo medbookRewriteRenderedUrls((string)ob_get_clean());
    }

    /**
     * Render view KHÔNG dùng layout (dùng cho auth, video-call...)
     */
    protected function renderOnly(string $view, array $data = []): void
    {
        $this->render($view, $data, 'none');
    }

    // ─── Redirect ───────────────────────────────────────────────────────────

    protected function redirect(string $url): void
    {
        header('Location: ' . medbookNormalizeInternalUrl($url));
        exit();
    }

    // ─── Auth Guards ────────────────────────────────────────────────────────

    /** Yêu cầu đăng nhập */
    protected function requireLogin(): void
    {
        if (empty($_SESSION['user_id'])) {
            $this->redirect('/CN/public/index.php?url=auth/login');
        }
    }

    /** Yêu cầu role cụ thể */
    protected function requireRole(string $role): void
    {
        $this->requireLogin();
        if (($_SESSION['role'] ?? '') !== $role) {
            $this->redirect('/CN/public/index.php?url=auth/login');
        }
    }

    /** Yêu cầu role bệnh nhân */
    protected function requirePatient(): void
    {
        $this->requireRole('benhnhan');
    }

    /** Yêu cầu role bác sĩ */
    protected function requireDoctor(): void
    {
        $this->requireRole('bacsi');
    }

    /** Yêu cầu role admin */
    protected function requireAdmin(): void
    {
        $this->requireRole('admin');
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    /** Trả về JSON (dùng cho API endpoint) */
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    /** Lấy tham số URL segment (ví dụ: /patient/dat-lich/5 → segment(2) = 5) */
    protected function param(int $index): string
    {
        $parts = explode('/', trim($_GET['url'] ?? '', '/'));
        return $parts[$index] ?? '';
    }

    /** POST data với giá trị mặc định */
    protected function post(string $key, string $default = ''): string
    {
        return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
    }

    /** GET data */
    protected function get(string $key, string $default = ''): string
    {
        return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
}
