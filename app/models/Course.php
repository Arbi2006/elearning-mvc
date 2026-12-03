<?php
class Course extends Model
{
    protected string $table = 'courses';

    /** Daftar kuliah sesuai peran: admin = semua, dosen = miliknya, mahasiswa = yang diikuti. */
    public function listFor(array $user): array
    {
        $sql = "SELECT c.*, u.full_name AS teacher_name,
                       (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
                FROM courses c JOIN users u ON u.id = c.teacher_id
                WHERE c.deleted_at IS NULL";
        $params = [];
        if ($user['role'] === 'teacher') {
            $sql .= " AND c.teacher_id = ?";
            $params[] = $user['id'];
        } elseif ($user['role'] === 'student') {
            $sql .= " AND c.id IN (SELECT course_id FROM enrollments WHERE student_id = ?)";
            $params[] = $user['id'];
        }
        $stmt = $this->db->prepare($sql . " ORDER BY c.name");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Hanya kuliah yang belum di-soft-delete. */
    public function findActive(int $id)
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, u.full_name AS teacher_name
             FROM courses c JOIN users u ON u.id = c.teacher_id
             WHERE c.id = ? AND c.deleted_at IS NULL"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function findByJoinCode(string $code)
    {
        $stmt = $this->db->prepare("SELECT * FROM courses WHERE join_code = ? AND deleted_at IS NULL");
        $stmt->execute([$code]);
        return $stmt->fetch();
    }

    /** Lapis 2 hak akses: apakah user boleh MEMBUKA kuliah ini? */
    public function canAccess(array $user, array $course): bool
    {
        if ($user['role'] === 'admin') return true;
        if ($user['role'] === 'teacher') return (int) $course['teacher_id'] === (int) $user['id'];
        return (new Enrollment())->isEnrolled((int) $course['id'], (int) $user['id']);
    }

    /** Lapis 2 hak akses: apakah user boleh MENGELOLA kuliah ini? */
    public function canManage(array $user, array $course): bool
    {
        return $user['role'] === 'admin'
            || ($user['role'] === 'teacher' && (int) $course['teacher_id'] === (int) $user['id']);
    }

    /** Mengembalikan id baru, atau 0 bila kode kuliah sudah dipakai. */
    public function create(array $d): int
    {
        try {
            $this->db->prepare(
                "INSERT INTO courses (code, name, description, teacher_id, join_code)
                 VALUES (:code, :name, :description, :teacher_id, :join_code)"
            )->execute($d + ['join_code' => $this->generateJoinCode()]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return 0;
            throw $e;
        }
    }

    public function update(int $id, array $d): bool
    {
        try {
            return $this->db->prepare(
                "UPDATE courses SET code = :code, name = :name, description = :description,
                        teacher_id = :teacher_id WHERE id = :id"
            )->execute($d + ['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return false;
            throw $e;
        }
    }

    public function softDelete(int $id): bool
    {
        return $this->db->prepare("UPDATE courses SET deleted_at = NOW() WHERE id = ?")->execute([$id]);
    }

    private function generateJoinCode(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I agar tidak membingungkan
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) $code .= $chars[random_int(0, strlen($chars) - 1)];
            $stmt = $this->db->prepare("SELECT 1 FROM courses WHERE join_code = ?");
            $stmt->execute([$code]);
        } while ($stmt->fetchColumn());
        return $code;
    }
}