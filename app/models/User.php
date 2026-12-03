<?php
class User extends Model
{
    protected string $table = 'users';

    /** Mengembalikan data user (tanpa password) bila valid dan aktif, selain itu false. */
    public function login(string $username, string $password)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Pesan gagal sengaja dibuat sama untuk username salah, password salah, dan akun nonaktif.
        if (!$user || !(int) $user['is_active'] || !password_verify($password, $user['password'])) {
            return false;
        }

        $this->db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?")->execute([$user['id']]);
        unset($user['password']);
        return $user;
    }

    public function isTeacher(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'teacher' AND is_active = 1");
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function teachers(): array
    {
        return $this->db->query(
            "SELECT id, full_name FROM users WHERE role = 'teacher' AND is_active = 1 ORDER BY full_name"
        )->fetchAll();
    }

    /** @return array{data: array, current_page: int, total_pages: int, total_data: int} */
    public function paginate(int $limit = 10, int $page = 1, string $search = '', string $role = ''): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;
        $where = [];
        $params = [];

        if ($search !== '') {
            // Nama parameter harus unik: PDO dengan EMULATE_PREPARES=false tidak boleh memakai nama yang sama dua kali.
            $where[] = "(full_name LIKE :s1 OR username LIKE :s2 OR identity_no LIKE :s3)";
            $params[':s1'] = $params[':s2'] = $params[':s3'] = '%' . $search . '%';
        }
        if (in_array($role, ['admin', 'teacher', 'student'], true)) {
            $where[] = "role = :role";
            $params[':role'] = $role;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM users {$whereSql}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT id, username, full_name, identity_no, role, is_active, created_at
             FROM users {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'current_page' => $page,
                'total_pages' => (int) ceil($total / max($limit, 1)), 'total_data' => $total];
    }

    public function usernameExists(string $username): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return (bool) $stmt->fetchColumn();
    }

    /** Mengembalikan id baru, atau 0 bila username sudah dipakai. */
    public function create(array $d): int
    {
        try {
            $this->db->prepare(
                "INSERT INTO users (username, password, full_name, identity_no, role)
                 VALUES (:username, :password, :full_name, :identity_no, :role)"
            )->execute([
                ':username'    => $d['username'],
                ':password'    => password_hash($d['password'], PASSWORD_DEFAULT),
                ':full_name'   => $d['full_name'],
                ':identity_no' => $d['identity_no'],
                ':role'        => $d['role'],
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return 0;
            throw $e;
        }
    }

    /** Password hanya diganti bila diisi. Username sengaja tidak bisa diubah. */
    public function update(int $id, array $d): bool
    {
        $sql = "UPDATE users SET full_name = :full_name, identity_no = :identity_no, role = :role";
        $params = [':full_name' => $d['full_name'], ':identity_no' => $d['identity_no'],
                   ':role' => $d['role'], ':id' => $id];
        if (!empty($d['password'])) {
            $sql .= ", password = :password";
            $params[':password'] = password_hash($d['password'], PASSWORD_DEFAULT);
        }
        return $this->db->prepare($sql . " WHERE id = :id")->execute($params);
    }

    public function setActive(int $id, bool $active): bool
    {
        return $this->db->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$active ? 1 : 0, $id]);
    }

    public function ownsActiveCourses(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM courses WHERE teacher_id = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }
}