<?php
function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string {
    return BASEURL . '/' . ltrim($path, '/');
}

function take_flash(): ?array {
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash']; unset($_SESSION['flash']);
    return $f;
}

function csrf_field(): string {
    return Security::field();
}

function tgl($value, string $format = 'd/m/Y H:i'): string {
    return $value ? date($format, strtotime((string) $value)) : '-';
}

/** Tampilkan halaman error (403/404/419) lalu hentikan eksekusi. */
function abort(int $code): void {
    $map = [
        403 => ['Akses ditolak', 'Anda tidak memiliki izin untuk membuka halaman ini.'],
        404 => ['Halaman tidak ditemukan', 'Halaman yang Anda cari tidak tersedia.'],
        419 => ['Sesi kedaluwarsa', 'Token keamanan tidak valid atau sesi berakhir. Muat ulang halaman lalu coba lagi.'],
    ];
    [$heading, $message] = $map[$code] ?? ['Terjadi kesalahan', ''];
    http_response_code($code);
    extract(view_shared_data());
    $title = (string) $code;
    require ROOT_PATH . '/app/views/errors/error.php';
    exit;
}

/** Data yang dibutuhkan setiap view (layout). */
function view_shared_data(): array {
    $user = Middleware::user();
    $role = $user['role'] ?? null;

    $nav = [
        'home'    => ['label' => 'Dashboard',   'url' => ''],
        'courses' => ['label' => 'Kuliah Saya', 'url' => 'courses'],
    ];
    if ($role === 'admin') {
        $nav['users'] = ['label' => 'Pengguna',  'url' => 'users'];
        $nav['logs']  = ['label' => 'Audit Log', 'url' => 'logs'];
    }

    $seg = strtolower(explode('/', trim($_GET['url'] ?? '', '/'))[0]);
    if ($seg === '' || $seg === 'dashboard') $seg = 'home';

    return [
        'flash'    => take_flash(),
        'loggedIn' => Middleware::isLoggedIn(),
        'user'     => $user,
        'current'  => $seg,
        'navItems' => $nav,
    ];
}

function format_size($bytes): string
{
    $b = (int) $bytes;
    if ($b >= 1048576) return number_format($b / 1048576, 1, ',', '.') . ' MB';
    if ($b >= 1024)    return number_format($b / 1024, 0, ',', '.') . ' KB';
    return $b . ' B';
}