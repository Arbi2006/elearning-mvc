<?php
class SubmissionsController extends Controller
{
    public function __construct() { $this->requireLogin(); }

    /** Mahasiswa mengumpulkan atau mengganti berkas. */
    public function store(): void
    {
        $this->postOnly();
        $this->authorize('submissions.submit');
        $user = Middleware::user();

        $assignments = new Assignment();
        $a = $assignments->findActive((int) ($_POST['assignment_id'] ?? 0)) ?: abort(404);
        if (!(new Enrollment())->isEnrolled((int) $a['course_id'], (int) $user['id'])) abort(403);

        $back = 'assignments/show/' . $a['id'];
        $submissions = new Submission();
        $existing = $submissions->findFor((int) $a['id'], (int) $user['id']);

        if ($existing && $existing['score'] !== null) {
            $this->flash('danger', 'Tugas sudah dinilai, berkas tidak dapat diganti.');
            $this->redirect($back);
        }
        if (time() > strtotime($a['due_at']) && !(int) $a['allow_late']) {
            $this->flash('danger', 'Tenggat sudah lewat. Pengumpulan ditutup.');
            $this->redirect($back);
        }

        try {
            $file = Upload::save('file', 'submissions', UPLOAD_MAX_SUBMISSION);
        } catch (UploadException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect($back);
        }

        try {
            $submissions->save([
                'assignment_id' => (int) $a['id'], 'student_id' => (int) $user['id'],
                'stored_name' => $file['stored_name'], 'original_name' => $file['original_name'],
                'mime' => $file['mime'], 'size' => $file['size'],
            ]);
        } catch (PDOException $e) {
            Upload::delete('submissions', $file['stored_name']); // jangan tinggalkan berkas yatim
            error_log('Simpan pengumpulan gagal: ' . $e->getMessage());
            $this->flash('danger', 'Gagal menyimpan pengumpulan.');
            $this->redirect($back);
        }

        if ($existing) Upload::delete('submissions', $existing['stored_name']); // buang berkas lama

        (new ActivityLog())->record($user['id'], 'SUBMIT', 'Tugas #' . $a['id'] . ': ' . $a['title'] . ($existing ? ' (kirim ulang)' : ''));
        $this->flash('success', $existing ? 'Berkas berhasil diganti.' : 'Tugas berhasil dikumpulkan.');
        $this->redirect($back);
    }

    /** Dosen pemilik atau admin melihat daftar pengumpulan. */
    public function index($assignmentId = 0): void
    {
        $this->authorize('submissions.view');
        $a = (new Assignment())->findActive((int) $assignmentId) ?: abort(404);
        $courses = new Course();
        $course = $courses->findActive((int) $a['course_id']) ?: abort(404);
        if (!$courses->canManage(Middleware::user(), $course)) abort(403);

        $this->view('submissions/index', [
            'title' => 'Pengumpulan: ' . $a['title'],
            'a'     => $a,
            'rows'  => (new Submission())->listForAssignment((int) $a['id'], (int) $a['course_id']),
        ]);
    }

    /** Hanya dosen pemilik kuliah. */
    public function grade(): void
    {
        $this->postOnly();
        $this->authorize('submissions.grade');

        $s = (new Submission())->detail((int) ($_POST['submission_id'] ?? 0)) ?: abort(404);
        if ($s['a_deleted'] !== null || $s['c_deleted'] !== null) abort(404);

        $courses = new Course();
        $course = $courses->findActive((int) $s['course_id']) ?: abort(404);
        if (!$courses->canManage(Middleware::user(), $course)) abort(403);

        $back = 'submissions/index/' . $s['assignment_id'];
        $raw = str_replace(',', '.', trim((string) ($_POST['score'] ?? '')));
        if ($raw === '' || !is_numeric($raw)) { $this->flash('danger', 'Nilai harus berupa angka.'); $this->redirect($back); }

        $score = (float) $raw;
        if ($score < 0 || $score > (int) $s['max_score']) {
            $this->flash('danger', 'Nilai harus antara 0 dan ' . (int) $s['max_score'] . '.');
            $this->redirect($back);
        }
        $feedback = trim((string) ($_POST['feedback'] ?? ''));
        if (mb_strlen($feedback) > 2000) { $this->flash('danger', 'Umpan balik maksimal 2000 karakter.'); $this->redirect($back); }

        (new Submission())->grade((int) $s['id'], $score, $feedback !== '' ? $feedback : null, (int) Middleware::user()['id']);
        (new ActivityLog())->record(Middleware::user()['id'], 'GRADE', 'Pengumpulan #' . $s['id'] . ' (' . $s['assignment_title'] . '): ' . $score);
        $this->flash('success', 'Nilai disimpan.');
        $this->redirect($back);
    }

    private function postOnly(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('courses');
    }
}