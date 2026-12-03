<?php
class AssignmentsController extends Controller
{
    private Assignment $assignments;
    private Course $courses;

    public function __construct()
    {
        $this->requireLogin();
        $this->assignments = new Assignment();
        $this->courses = new Course();
    }

    public function show($id = 0): void
    {
        $this->authorize('courses.view');
        $a = $this->assignments->findActive((int) $id) ?: abort(404);
        $user = Middleware::user();
        $course = $this->courses->findActive((int) $a['course_id']) ?: abort(404);
        if (!$this->courses->canAccess($user, $course)) abort(403);

        $submission = null;
        $canSubmit = false;
        if ($user['role'] === 'student') {
            $submission = (new Submission())->findFor((int) $a['id'], (int) $user['id']) ?: null;
            $open = time() <= strtotime($a['due_at']) || (int) $a['allow_late'] === 1;
            $canSubmit = $open && (!$submission || $submission['score'] === null);
        }

        $this->view('assignments/show', [
            'title'      => $a['title'],
            'a'          => $a,
            'submission' => $submission,
            'canSubmit'  => $canSubmit,
            'canManage'  => $this->courses->canManage($user, $course),
        ]);
    }

    public function create($courseId = 0): void
    {
        $this->authorize('assignments.manage');
        $course = $this->manageableCourse((int) $courseId);
        $this->view('assignments/form', ['title' => 'Buat Tugas', 'course' => $course, 'a' => null]);
    }

    public function store(): void
    {
        $this->postOnly();
        $this->authorize('assignments.manage');
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $course = $this->manageableCourse($courseId);

        [$data, $error] = $this->payload();
        if ($error) { $this->flash('danger', $error); $this->redirect('assignments/create/' . $courseId); }

        $id = $this->assignments->create($data + ['course_id' => $courseId]);
        (new ActivityLog())->record(Middleware::user()['id'], 'ASSIGNMENT_CREATE', '#' . $id . ': ' . $data['title'] . ' (' . $course['code'] . ')');
        $this->flash('success', 'Tugas dibuat.');
        $this->redirect('courses/show/' . $courseId . '?tab=tugas');
    }

    public function edit($id = 0): void
    {
        $this->authorize('assignments.manage');
        $a = $this->assignments->findActive((int) $id) ?: abort(404);
        $course = $this->manageableCourse((int) $a['course_id']);
        $this->view('assignments/form', ['title' => 'Edit Tugas', 'course' => $course, 'a' => $a]);
    }

    public function update(): void
    {
        $this->postOnly();
        $this->authorize('assignments.manage');
        $id = (int) ($_POST['id'] ?? 0);
        $a = $this->assignments->findActive($id) ?: abort(404);
        $this->manageableCourse((int) $a['course_id']);

        [$data, $error] = $this->payload();
        if ($error) { $this->flash('danger', $error); $this->redirect('assignments/edit/' . $id); }

        $this->assignments->update($id, $data);
        (new ActivityLog())->record(Middleware::user()['id'], 'ASSIGNMENT_UPDATE', '#' . $id . ': ' . $data['title']);
        $this->flash('success', 'Tugas diperbarui.');
        $this->redirect('assignments/show/' . $id);
    }

    public function delete($id = 0): void
    {
        $this->postOnly();
        $this->authorize('assignments.manage');
        $a = $this->assignments->findActive((int) $id) ?: abort(404);
        $this->manageableCourse((int) $a['course_id']);

        $this->assignments->softDelete((int) $a['id']);
        (new ActivityLog())->record(Middleware::user()['id'], 'DELETE', 'Tugas #' . $a['id'] . ': ' . $a['title'] . ' (soft delete)');
        $this->flash('success', 'Tugas dihapus.');
        $this->redirect('courses/show/' . $a['course_id'] . '?tab=tugas');
    }

    private function postOnly(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('courses');
    }

    private function manageableCourse(int $courseId): array
    {
        $course = $this->courses->findActive($courseId) ?: abort(404);
        if (!$this->courses->canManage(Middleware::user(), $course)) abort(403);
        return $course;
    }

    /** @return array{0: ?array, 1: ?string} */
    private function payload(): array
    {
        $title = trim($_POST['title'] ?? '');
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) return [null, 'Judul tugas 3-150 karakter.'];

        $due = DateTime::createFromFormat('Y-m-d\TH:i', (string) ($_POST['due_at'] ?? ''));
        if (!$due) return [null, 'Tenggat tidak valid.'];

        $max = (int) ($_POST['max_score'] ?? 100);
        if ($max < 1 || $max > 1000) return [null, 'Nilai maksimum 1-1000.'];

        return [[
            'title'       => $title,
            'description' => trim($_POST['description'] ?? ''),
            'due_at'      => $due->format('Y-m-d H:i:s'),
            'max_score'   => $max,
            'allow_late'  => isset($_POST['allow_late']) ? 1 : 0,
        ], null];
    }
}