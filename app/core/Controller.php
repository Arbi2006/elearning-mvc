<?php
class Controller
{
    protected function view(string $view, array $data = []): void
    {
        $data = array_merge(view_shared_data(), $data);
        extract($data);
        require ROOT_PATH . '/app/views/' . $view . '.php';
    }

    protected function model(string $model) { return new $model(); }

    protected function redirect(string $path): void
    {
        header('Location: ' . BASEURL . '/' . ltrim($path, '/'));
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    protected function requireLogin(): void { Middleware::requireLogin(); }

    /** Cek izin berbasis peran; gagal = 403. */
    protected function authorize(string $permission): void
    {
        if (!Middleware::can($permission)) abort(403);
    }
}