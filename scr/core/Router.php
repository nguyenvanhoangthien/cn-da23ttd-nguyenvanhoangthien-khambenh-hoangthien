<?php
require_once __DIR__ . '/../includes/url.php';

/**
 * Router – ánh xạ URL path → Controller@method
 *
 * URL format: /CN/public/index.php?url=controller/method/param
 * Hoặc với .htaccess rewrite: /CN/controller/method/param
 */
class Router
{
    /** @var array<string, array{controller:string, method:string}> */
    private array $routes = [];

    /** Đăng ký một route */
    public function add(string $path, string $controller, string $method): void
    {
        $this->routes[$path] = ['controller' => $controller, 'method' => $method];
    }

    /** Xử lý request hiện tại */
    public function dispatch(): void
    {
        $url = $this->parseUrl();

        // Thử khớp chính xác trước
        if (isset($this->routes[$url])) {
            $this->run($this->routes[$url], $url);
            return;
        }

        // Thử khớp với tham số (VD: patient/dat-lich/5 → pattern: patient/dat-lich)
        $parts = explode('/', $url);
        // Thử path không có tham số cuối
        while (count($parts) > 1) {
            array_pop($parts);
            $pattern = implode('/', $parts);
            if (isset($this->routes[$pattern])) {
                $this->run($this->routes[$pattern], $pattern);
                return;
            }
        }

        // 404
        http_response_code(404);
        echo '<h2>404 – Không tìm thấy trang</h2><a href="' . htmlspecialchars(medbookUrl('public/index.php'), ENT_QUOTES, 'UTF-8') . '">Về trang chủ</a>';
    }

    private function parseUrl(): string
    {
        $url = $_GET['url'] ?? 'auth/login';
        return strtolower(trim(htmlspecialchars_decode($url), '/'));
    }

    private function run(array $route, string $path): void
    {
        $this->guardRoute($path);

        $controllerClass  = $route['controller'];
        $controllerMethod = $route['method'];

        $controllerFile = __DIR__ . '/../app/controllers/' . $controllerClass . '.php';
        if (!file_exists($controllerFile)) {
            die("Controller không tồn tại: $controllerClass");
        }

        require_once $controllerFile;

        if (!class_exists($controllerClass)) {
            die("Class không tồn tại: $controllerClass");
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $controllerMethod)) {
            die("Method không tồn tại: $controllerClass::$controllerMethod");
        }

        $controller->$controllerMethod();
    }

    private function guardRoute(string $path): void
    {
        $requiredRole = null;
        if ($path === 'shared/profile' || $path === 'patient/video-call') {
            $requiredRole = '';
        } elseif (strpos($path, 'patient/') === 0) {
            $requiredRole = 'benhnhan';
        } elseif (strpos($path, 'doctor/') === 0) {
            $requiredRole = 'bacsi';
        } elseif (strpos($path, 'admin/') === 0) {
            $requiredRole = 'admin';
        }

        if ($requiredRole === null) {
            return;
        }

        if (empty($_SESSION['user_id'])) {
            header('Location: ' . medbookUrl('login.php'));
            exit();
        }

        if ($requiredRole === '' || ($_SESSION['role'] ?? '') === $requiredRole) {
            return;
        }

        if ($requiredRole === 'benhnhan') {
            if (($_SESSION['role'] ?? '') === 'admin') {
                header('Location: ' . medbookUrl('admin/index.php'));
                exit();
            }
            if (($_SESSION['role'] ?? '') === 'bacsi') {
                header('Location: ' . medbookUrl('bacsi/index.php'));
                exit();
            }
        }

        header('Location: ' . medbookUrl('login.php'));
        exit();
    }
}
