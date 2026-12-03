<?php
class CoursesController extends Controller
{
    private Course $courses;

    public function __construct()
    {
        $this->requireLogin();
        $this->courses = new Course();
    }

    public function index(): void
    {
        $this->authorize('courses.view');
        $this->view('courses/index', [
            'title'   => 'Kuliah Saya',
            'courses' => $this->courses->listFor(Middleware::user()),
        ]);
    }

    public function show($id = 0): void
    {
        $this->authorize('courses.view');
        $course = $this->courses->findActive((int) $id) ?: abort(404);
        $user = Middleware::user();
        if (!$this->courses->canAccess($user, $course)) abort(403);

        $canManage = $this->courses->canManage($user, $course);
        $tab = $_GET['tab'] ?? 'materi';
        if (!in_array($tab, ['materi', 'tugas', 'peserta'], true) || ($tab === 'peserta' && !$canManage)) {
            $tab = 'materi';
        }

        $this->view('courses/show', [
            'title'       => $course['name'],
            'course'      => $course,
            'canManage'   => $canManage,
            'tab'         => $tab,
            'students'    => $canManage ? (new Enrollment())->students((int) $course['id']) : [],
            'materials'   => $tab === 'materi' ? (new Material())->listForCourse((int) $course['id']) : [],
            'assignments' => $tab === 'tugas'
                ? (new Assignment())->listForCourse((int) $course['id'], $user['role'] === 'student' ? (int) $user['id'] : 0)
                : [],
        ]);
    }
       
    public function create(): void
    {
        $this->authorize('courses.create');
        $this->view('courses/form', [
            'title'    => 'Tambah Kuliah',
            'course'   => null,
            'teachers' => $this->teachersForAdmin(),
        ]);
    }

    public function store(): void
    {
        $this->postOnly('courses');
        $this->authorize('courses.create');
        [$data, $error] = $this->payload();
        if ($error) { $this->flash('danger', $error); $this->redirect('courses/create'); }

        $id = $this->courses->create($data);
        if ($id === 0) { $this->flash('danger', 'Kode kuliah sudah dipakai.'); $this->redirect('courses/create'); }

        (new ActivityLog())->record(Middleware::user()['id'], 'COURSE_CREATE', $data['code'] . ' - ' . $data['name']);
        $this->flash('success', 'Kuliah dibuat. Bagikan kode gabung ke mahasiswa.');
        $this->redirect('courses/show/' . $id);
    }

    public function edit($id = 0): void
    {
        $this->authorize('courses.update');
        $course = $this->manageable((int) $id);
        $this->view('courses/form', [
            'title'    => 'Edit Kuliah',
            'course'   => $course,
            'teachers' => $this->teachersForAdmin(),
        ]);
    }

    public function update(): void
    {
        $this->postOnly('courses');
        $this->authorize('courses.update');
        $id = (int) ($_POST['id'] ?? 0);
        $this->manageable($id);

        [$data, $error] = $this->payload();
        if ($error) { $this->flash('danger', $error); $this->redirect('courses/edit/' . $id); }
        if (!$this->courses->update($id, $data)) {
            $this->flash('danger', 'Kode kuliah sudah dipakai.');
            $this->redirect('courses/edit/' . $id);
        }

        (new ActivityLog())->record(Middleware::user()['id'], 'COURSE_UPDATE', $data['code']);
        $this->flash('success', 'Kuliah diperbarui.');
        $this->redirect('courses/show/' . $id);
    }

    public function delete($id = 0): void
    {
        $this->postOnly('courses');
        $this->authorize('courses.update');
        $course = $this->manageable((int) $id);
        $this->courses->softDelete((int) $course['id']);
        (new ActivityLog())->record(Middleware::user()['id'], 'DELETE', 'Kuliah: ' . $course['code'] . ' (soft delete)');
        $this->flash('success', 'Kuliah dihapus.');
        $this->redirect('courses');
    }

    // ---- helper privat (tidak bisa dipanggil lewat URL) ----

    private function postOnly(string $redirect): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect($redirect);
    }

    /** Kuliah harus ada (404) dan boleh dikelola user ini (403). */
    private function manageable(int $id): array
    {
        $course = $this->courses->findActive($id) ?: abort(404);
        if (!$this->courses->canManage(Middleware::user(), $course)) abort(403);
        return $course;
    }

    private function teachersForAdmin(): array
    {
        return Middleware::user()['role'] === 'admin' ? (new User())->teachers() : [];
    }

    /** @return array{0: ?array, 1: ?string} [data, pesanError] */
    private function payload(): array
    {
        $user = Middleware::user();
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');

        $teacherId = (int) $user['id'];
        if ($user['role'] === 'admin') {
            $teacherId = (int) ($_POST['teacher_id'] ?? 0);
            if (!(new User())->isTeacher($teacherId)) return [null, 'Pilih dosen pengampu yang valid.'];
        }
        if (!preg_match('/^[A-Z0-9\- ]{2,20}$/', $code)) return [null, 'Kode kuliah 2-20 karakter (huruf, angka, strip).'];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) return [null, 'Nama kuliah 3-150 karakter.'];

        return [[
            'code' => $code, 'name' => $name,
            'description' => trim($_POST['description'] ?? ''),
            'teacher_id' => $teacherId,
        ], null];
    }
}