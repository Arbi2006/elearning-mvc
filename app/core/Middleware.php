<?php
class Middleware
{
    private const PERMISSIONS = [
        'admin' => ['users.manage', 'courses.view', 'courses.create', 'courses.update',
                    'enrollments.remove', 'materials.view', 'materials.upload',
                    'assignments.manage', 'submissions.view', 'logs.view'],
        'teacher' => ['courses.view', 'courses.create', 'courses.update', 'enrollments.remove',
                      'materials.view', 'materials.upload', 'assignments.manage',
                      'submissions.view', 'submissions.grade'],
        'student' => ['courses.view', 'courses.join', 'materials.view',
                      'submissions.submit', 'submissions.view'],
    ];

    public static function user(): ?array { return $_SESSION['user'] ?? null; }

    public static function isLoggedIn(): bool { return !empty($_SESSION['user']); }

    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Silakan login terlebih dahulu.'];
            header('Location: ' . BASEURL . '/auth/login');
            exit;
        }
        self::refreshUser();
    }

    /** Cek ulang ke DB sekali per request: akun nonaktif langsung keluar, perubahan peran langsung berlaku. */
    private static function refreshUser(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;

        $stmt = Database::getInstance()->pdo()->prepare(
            "SELECT full_name, role, is_active FROM users WHERE id = ?"
        );
        $stmt->execute([$_SESSION['user']['id']]);
        $row = $stmt->fetch();

        if (!$row || !(int) $row['is_active']) {
            Security::logout();
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Akun Anda tidak aktif. Hubungi admin.'];
            header('Location: ' . BASEURL . '/auth/login');
            exit;
        }
        $_SESSION['user']['role'] = $row['role'];
        $_SESSION['user']['full_name'] = $row['full_name'];
    }

    /** Default deny: izin yang tidak terdaftar = tidak boleh. */
    public static function can(string $permission): bool
    {
        $role = $_SESSION['user']['role'] ?? '';
        return in_array($permission, self::PERMISSIONS[$role] ?? [], true);
    }
}