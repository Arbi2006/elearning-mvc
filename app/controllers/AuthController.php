<?php
class AuthController extends Controller
{
    public function login(): void
    {
        if (Middleware::isLoggedIn()) $this->redirect('');
        $this->view('auth/login', ['title' => 'Login']);
    }

    public function authenticate(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('auth/login');

        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $log = new ActivityLog();

        $user = ($username !== '' && $password !== '')
            ? $this->model('User')->login($username, $password)
            : false;

        if (!$user) {
            $log->record(null, 'LOGIN_GAGAL', 'Username: ' . $username);
            $this->flash('danger', 'Username atau password salah.');
            $this->redirect('auth/login');
        }

        Security::login([
            'id'        => (int) $user['id'],
            'username'  => $user['username'],
            'full_name' => $user['full_name'],
            'role'      => $user['role'],
        ]);
        $log->record((int) $user['id'], 'LOGIN', 'Login berhasil');
        $this->flash('success', 'Selamat datang, ' . $user['full_name'] . '!');
        $this->redirect('');
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('');
        $user = Middleware::user();
        if ($user) (new ActivityLog())->record($user['id'], 'LOGOUT', null);
        Security::logout();
        $this->flash('success', 'Anda telah keluar.');
        $this->redirect('auth/login');
    }
}