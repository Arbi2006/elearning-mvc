<?php
class EnrollmentsController extends Controller
{
    public function __construct() { $this->requireLogin(); }

    public function join(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('courses');
        $this->authorize('courses.join');

        $code = strtoupper(trim($_POST['join_code'] ?? ''));
        $course = $code !== '' ? (new Course())->findByJoinCode($code) : false;
        if (!$course) {
            $this->flash('danger', 'Kode gabung tidak valid.');
            $this->redirect('courses');
        }

        $user = Middleware::user();
        if (!(new Enrollment())->enroll((int) $course['id'], (int) $user['id'])) {
            $this->flash('warning', 'Anda sudah terdaftar di kuliah ini.');
            $this->redirect('courses/show/' . $course['id']);
        }

        (new ActivityLog())->record($user['id'], 'JOIN', 'Kuliah: ' . $course['code']);
        $this->flash('success', 'Berhasil bergabung ke ' . $course['name'] . '.');
        $this->redirect('courses/show/' . $course['id']);
    }

    public function remove(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('courses');
        $this->authorize('enrollments.remove');

        $courses = new Course();
        $course = $courses->findActive((int) ($_POST['course_id'] ?? 0)) ?: abort(404);
        if (!$courses->canManage(Middleware::user(), $course)) abort(403);

        $studentId = (int) ($_POST['student_id'] ?? 0);
        (new Enrollment())->remove((int) $course['id'], $studentId);
        (new ActivityLog())->record(Middleware::user()['id'], 'ENROLL_REMOVE', 'Kuliah ' . $course['code'] . ', user #' . $studentId);
        $this->flash('success', 'Peserta dikeluarkan.');
        $this->redirect('courses/show/' . $course['id'] . '?tab=peserta');
    }
}