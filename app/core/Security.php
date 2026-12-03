<?php
class Security
{
    private const IDLE_SECONDS = 1800; // 30 menit

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('ELEARNSESS');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/',
            'secure' => $https, 'httponly' => true, 'samesite' => 'Lax',
        ]);
        session_start();

        if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > self::IDLE_SECONDS) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Sesi berakhir karena tidak aktif. Silakan login kembali.'];
        }
        $_SESSION['last_activity'] = time();
    }

    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function guardCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;

        // Unggahan melebihi post_max_size: PHP mengosongkan $_POST dan $_FILES.
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Ukuran unggahan melebihi batas server.'];
            $ref = $_SERVER['HTTP_REFERER'] ?? '';
            header('Location: ' . (str_starts_with($ref, BASEURL) ? $ref : BASEURL . '/'));
            exit;
        }

        $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) abort(419);
    }

    /** Dipanggil saat login berhasil: cegah session fixation. */
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}