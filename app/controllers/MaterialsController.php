<?php
class MaterialsController extends Controller
{
    public function __construct() { $this->requireLogin(); }

    public function create($courseId = 0): void
    {
        $this->authorize('materials.upload');
        $course = $this->manageableCourse((int) $courseId);
        $this->view('materials/form', ['title' => 'Unggah Materi', 'course' => $course]);
    }

    public function store(): void
    {
        $this->postOnly();
        $this->authorize('materials.upload');
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $course = $this->manageableCourse($courseId);
        $back = 'materials/create/' . $courseId;

        $title = trim($_POST['title'] ?? '');
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $this->flash('danger', 'Judul materi 3-150 karakter.');
            $this->redirect($back);
        }

        try {
            $file = Upload::save('file', 'materials', UPLOAD_MAX_MATERIAL);
        } catch (UploadException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect($back);
        }

        try {
            $id = (new Material())->create([
                'course_id'     => $courseId,
                'title'         => $title,
                'description'   => trim($_POST['description'] ?? ''),
                'stored_name'   => $file['stored_name'],
                'original_name' => $file['original_name'],
                'mime'          => $file['mime'],
                'size'          => $file['size'],
                'uploaded_by'   => Middleware::user()['id'],
            ]);
        } catch (PDOException $e) {
            Upload::delete('materials', $file['stored_name']); // jangan tinggalkan berkas yatim
            error_log('Simpan materi gagal: ' . $e->getMessage());
            $this->flash('danger', 'Gagal menyimpan materi.');
            $this->redirect($back);
        }

        (new ActivityLog())->record(Middleware::user()['id'], 'UPLOAD', 'Materi #' . $id . ': ' . $title . ' (' . $course['code'] . ')');
        $this->flash('success', 'Materi berhasil diunggah.');
        $this->redirect('courses/show/' . $courseId . '?tab=materi');
    }

    public function delete($id = 0): void
    {
        $this->postOnly();
        $this->authorize('materials.upload');
        $materials = new Material();
        $m = $materials->findActive((int) $id) ?: abort(404);
        $this->manageableCourse((int) $m['course_id']);

        $materials->softDelete((int) $m['id']);
        (new ActivityLog())->record(Middleware::user()['id'], 'DELETE', 'Materi #' . $m['id'] . ': ' . $m['title'] . ' (soft delete)');
        $this->flash('success', 'Materi dihapus.');
        $this->redirect('courses/show/' . $m['course_id'] . '?tab=materi');
    }

    private function postOnly(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('courses');
    }

    /** Kuliah harus ada (404) dan boleh dikelola user ini (403). */
    private function manageableCourse(int $courseId): array
    {
        $courses = new Course();
        $course = $courses->findActive($courseId) ?: abort(404);
        if (!$courses->canManage(Middleware::user(), $course)) abort(403);
        return $course;
    }
}