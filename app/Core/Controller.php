<?php
namespace App\Core;

abstract class Controller
{
    protected function view(string $template, array $data = []): void
    {
        $data['_user']  = Auth::user();
        $data['_app']   = $GLOBALS['APP_CONFIG']['app'];
        $data['_flashes'] = Flash::pop();
        extract($data, EXTR_SKIP);

        $viewFile = __DIR__ . '/../Views/' . $template . '.php';
        if (!file_exists($viewFile)) {
            http_response_code(500);
            die("View not found: $template");
        }

        require __DIR__ . '/../Views/layouts/header.php';
        require $viewFile;
        require __DIR__ . '/../Views/layouts/footer.php';
    }

    protected function raw(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/' . $template . '.php';
    }

    protected function redirect(string $to): void
    {
        header('Location: ' . $to);
        exit;
    }

    protected function json($payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function post(string $k, $default = null)
    {
        return $_POST[$k] ?? $default;
    }

    protected function query(string $k, $default = null)
    {
        return $_GET[$k] ?? $default;
    }

    protected function csrfCheck(): void
    {
        if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '!')) {
            http_response_code(400);
            die('Invalid CSRF token.');
        }
    }

    protected function requireLogin(): array
    {
        $u = Auth::user();
        if (!$u) {
            Flash::set('warning', 'Please sign in to continue.');
            $this->redirect('/login');
        }
        return $u;
    }

    protected function requireRole(array $roles): array
    {
        $u = $this->requireLogin();
        if (!in_array($u['role'], $roles, true)) {
            http_response_code(403);
            Flash::set('danger', 'Access denied: this page is for ' . implode(' / ', $roles) . ' only.');
            $this->redirect('/dashboard');
        }
        return $u;
    }
}
