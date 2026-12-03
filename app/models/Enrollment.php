<?php
class Enrollment extends Model
{
    protected string $table = 'enrollments';

    public function isEnrolled(int $courseId, int $studentId): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM enrollments WHERE course_id = ? AND student_id = ?");
        $stmt->execute([$courseId, $studentId]);
        return (bool) $stmt->fetchColumn();
    }

    /** false bila sudah terdaftar (dijaga UNIQUE course_id + student_id). */
    public function enroll(int $courseId, int $studentId): bool
    {
        try {
            return $this->db->prepare("INSERT INTO enrollments (course_id, student_id) VALUES (?, ?)")
                            ->execute([$courseId, $studentId]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return false;
            throw $e;
        }
    }

    public function students(int $courseId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.full_name, u.username, u.identity_no, e.created_at
             FROM enrollments e JOIN users u ON u.id = e.student_id
             WHERE e.course_id = ? ORDER BY u.full_name"
        );
        $stmt->execute([$courseId]);
        return $stmt->fetchAll();
    }

    public function remove(int $courseId, int $studentId): bool
    {
        return $this->db->prepare("DELETE FROM enrollments WHERE course_id = ? AND student_id = ?")
                        ->execute([$courseId, $studentId]);
    }
}