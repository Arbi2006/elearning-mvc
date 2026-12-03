<?php
class Assignment extends Model
{
    protected string $table = 'assignments';

    /** Daftar tugas satu kuliah. $studentId > 0 menyertakan status pengumpulan mahasiswa itu. */
    public function listForCourse(int $courseId, int $studentId = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*,
                    (SELECT COUNT(*) FROM submissions x WHERE x.assignment_id = a.id) AS submitted_count,
                    s.id AS submission_id, s.score, s.submitted_at
             FROM assignments a
             LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = :sid
             WHERE a.course_id = :cid AND a.deleted_at IS NULL
             ORDER BY a.due_at DESC, a.id DESC"
        );
        $stmt->execute([':sid' => $studentId, ':cid' => $courseId]);
        return $stmt->fetchAll();
    }

    /** Tugas aktif pada kuliah yang juga aktif. */
    public function findActive(int $id)
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, c.name AS course_name, c.code AS course_code, c.teacher_id
             FROM assignments a JOIN courses c ON c.id = a.course_id
             WHERE a.id = ? AND a.deleted_at IS NULL AND c.deleted_at IS NULL"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $d): int
    {
        $this->db->prepare(
            "INSERT INTO assignments (course_id, title, description, due_at, max_score, allow_late)
             VALUES (:course_id, :title, :description, :due_at, :max_score, :allow_late)"
        )->execute($d);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): bool
    {
        return $this->db->prepare(
            "UPDATE assignments SET title = :title, description = :description, due_at = :due_at,
                    max_score = :max_score, allow_late = :allow_late WHERE id = :id"
        )->execute($d + ['id' => $id]);
    }

    public function softDelete(int $id): bool
    {
        return $this->db->prepare("UPDATE assignments SET deleted_at = NOW() WHERE id = ?")->execute([$id]);
    }
}