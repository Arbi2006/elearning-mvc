<?php
class FilesController extends Controller
{
    public function __construct() { $this->requireLogin(); }

    public function material($id = 0): void
    {
        $this->authorize('materials.view');
        $m = (new Material())->findActive((int) $id) ?: abort(404);

        $courses = new Course();
        $course = $courses->findActive((int) $m['course_id']) ?: abort(404);
        if (!$courses->canAccess(Middleware::user(), $course)) abort(403);
        
        (new ActivityLog())->record(Middleware::user()['id'], 'DOWNLOAD', 'Materi #' . $m['id']);
        $this->send(Upload::path('materials', $m['stored_name']), $m['mime'], $m['original_name']);
    }

    /** Berkas tugas: hanya pemiliknya, dosen pemilik kuliah, atau admin. */
    public function submission($id = 0): void
    {
        $this->authorize('submissions.view');
        $s = (new Submission())->detail((int) $id) ?: abort(404);
        if ($s['a_deleted'] !== null || $s['c_deleted'] !== null) abort(404);

        $user = Middleware::user();
        $own = $user['role'] === 'student' && (int) $s['student_id'] === (int) $user['id'];
        if (!$own) {
            $courses = new Course();
            $course = $courses->findActive((int) $s['course_id']) ?: abort(404);
            if (!$courses->canManage($user, $course)) abort(403);
        }

        $this->send(Upload::path('submissions', $s['stored_name']), $s['mime'], $s['original_name']);
    }

    private function send(?string $path, string $mime, string $name): void
    {
        if ($path === null) abort(404);

        $ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name);
        while (ob_get_level() > 0) ob_end_clean();

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}