<?php
class UsersController extends Controller
{
    private const ROLES = ['admin', 'teacher', 'student'];
    private User $users;

    public function __construct()
    {
        $this->requireLogin();
        $this->authorize('users.manage');
        $this->users = new User();
    }

    public function index(): void
    {
        $limit = (int) ($_GET['limit'] ?? 10);
        if (!in_array($limit, [5, 10, 20, 50, 100], true)) $limit = 10;
        $search = trim($_GET['search'] ?? '');
        $role = (string) ($_GET['role'] ?? '');

        $this->view('users/index', [
            'title'        => 'Kelola Pengguna',
            'users'        => $this->users->paginate($limit, (int) ($_GET['page'] ?? 1), $search, $role),
            'search'       => $search,
            'roleFilter'   => $role,
            'currentLimit' => $limit,
        ]);
    }

    public function create(): void
    {
        $this->view('users/form', ['title' => 'Tambah Pengguna', 'u' => null]);
    }

    public function store(): void
    {
        $this->postOnly();
        [$data, $error] = $this->payload(true);
        if ($error) { $this->flash('danger', $error); $this->redirect('users/create'); }

        if ($this->users->create($data) === 0) {
            $this->flash('danger', 'Username sudah dipakai.');
            $this->redirect('users/create');
        }
        (new ActivityLog())->record(Middleware::user()['id'], 'USER_CREATE', $data['username'] . ' (' . $data['role'] . ')');
        $this->flash('success', 'Pengguna ditambahkan.');
        $this->redirect('users');
    }

    public function edit($id = 0): void
    {
        $u = $this->users->find((int) $id) ?: abort(404);
        $this->view('users/form', ['title' => 'Edit Pengguna', 'u' => $u]);
    }

    public function update(): void
    {
        $this->postOnly();
        $id = (int) ($_POST['id'] ?? 0);
        $u = $this->users->find($id) ?: abort(404);
        $me = Middleware::user();

        [$data, $error] = $this->payload(false);
        if (!$error && $id === (int) $me['id'] && $data['role'] !== $u['role']) {
            $error = 'Anda tidak dapat mengubah peran akun sendiri.';
        }
        if (!$error && $u['role'] === 'teacher' && $data['role'] !== 'teacher' && $this->users->ownsActiveCourses($id)) {
            $error = 'Dosen ini masih mengampu kuliah aktif. Pindahkan kuliahnya terlebih dahulu.';
        }
        if ($error) { $this->flash('danger', $error); $this->redirect('users/edit/' . $id); }

        $this->users->update($id, $data);
        (new ActivityLog())->record($me['id'], 'USER_UPDATE', $u['username'] . ' -> ' . $data['role']);
        $this->flash('success', 'Pengguna diperbarui.');
        $this->redirect('users');
    }

    public function toggle($id = 0): void
    {
        $this->postOnly();
        $id = (int) $id;
        $u = $this->users->find($id) ?: abort(404);
        $me = Middleware::user();

        if ($id === (int) $me['id']) {
            $this->flash('danger', 'Anda tidak dapat menonaktifkan akun sendiri.');
            $this->redirect('users');
        }
        $activate = !(int) $u['is_active'];
        $this->users->setActive($id, $activate);
        (new ActivityLog())->record($me['id'], $activate ? 'USER_ACTIVATE' : 'USER_DEACTIVATE', $u['username']);
        $this->flash('success', 'Akun ' . $u['username'] . ($activate ? ' diaktifkan.' : ' dinonaktifkan.'));
        $this->redirect('users');
    }

    private function postOnly(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('users');
    }

    /** @return array{0: ?array, 1: ?string} */
    private function payload(bool $isCreate): array
    {
        $username = strtolower(trim($_POST['username'] ?? ''));
        $fullName = trim($_POST['full_name'] ?? '');
        $identity = trim($_POST['identity_no'] ?? '');
        $role     = (string) ($_POST['role'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($isCreate && !preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
            return [null, 'Username 3-30 karakter: huruf kecil, angka, titik, atau garis bawah.'];
        }
        if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) return [null, 'Nama lengkap 3-100 karakter.'];
        if (mb_strlen($identity) > 30) return [null, 'NIM/NIDN maksimal 30 karakter.'];
        if (!in_array($role, self::ROLES, true)) return [null, 'Peran tidak valid.'];
        if (($isCreate || $password !== '') && mb_strlen($password) < 8) return [null, 'Password minimal 8 karakter.'];

        return [[
            'username' => $username, 'full_name' => $fullName,
            'identity_no' => $identity !== '' ? $identity : null,
            'role' => $role, 'password' => $password,
        ], null];
    }
}