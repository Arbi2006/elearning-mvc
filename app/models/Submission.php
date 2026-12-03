<?php
class Submission extends Model
{
    protected string $table = 'submissions';

    public function findFor(int $assignmentId, int $studentId)
    {
        $stmt = $this->db->prepare("SELECT * FROM submissions WHERE assignment_id = ? AND student_id = ?");
        $stmt->execute([$assignmentId, $studentId]);
        return $stmt->fetch();
    }

    /** Pengumpulan + status tugas dan kuliahnya (untuk pemeriksaan hak akses). */
    public function detail(int $id)
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, a.title AS assignment_title, a.max_score, a.course_id,
                    a.deleted_at AS a_deleted, c.deleted_at AS c_deleted
             FROM submissions s
             JOIN assignments a ON a.id = s.assignment_id
             JOIN courses c ON c.id = a.course_id
             WHERE s.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /** Semua peserta kuliah, termasuk yang belum mengumpulkan. */
    public function listForAssignment(int $assignmentId, int $courseId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id AS student_id, u.full_name, u.identity_no,
                    s.id AS submission_id, s.original_name, s.size, s.submitted_at, s.score, s.feedback
             FROM enrollments e
             JOIN users u ON u.id = e.student_id
             LEFT JOIN submissions s ON s.assignment_id = :aid AND s.student_id = u.id
             WHERE e.course_id = :cid
             ORDER BY u.full_name"
        );
        $stmt->execute([':aid' => $assignmentId, ':cid' => $courseId]);
        return $stmt->fetchAll();
    }

    /** Satu baris per (tugas, mahasiswa) dijaga UNIQUE; mengumpulkan ulang mereset nilai. */
    public function save(array $d): void
    {
        $this->db->prepare(
            "INSERT INTO submissions (assignment_id, student_id, stored_name, original_name, mime, size, submitted_at)
             VALUES (:a, :s, :stored, :orig, :mime, :size, :at)
             ON DUPLICATE KEY UPDATE stored_name = VALUES(stored_name), original_name = VALUES(original_name),
                 mime = VALUES(mime), size = VALUES(size), submitted_at = VALUES(submitted_at),
                 score = NULL, feedback = NULL, graded_by = NULL, graded_at = NULL"
        )->execute([
            ':a' => $d['assignment_id'], ':s' => $d['student_id'], ':stored' => $d['stored_name'],
            ':orig' => $d['original_name'], ':mime' => $d['mime'], ':size' => $d['size'],
            ':at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function grade(int $id, float $score, ?string $feedback, int $graderId): bool
    {
        return $this->db->prepare(
            "UPDATE submissions SET score = :score, feedback = :fb, graded_by = :g, graded_at = NOW() WHERE id = :id"
        )->execute([':score' => $score, ':fb' => $feedback, ':g' => $graderId, ':id' => $id]);
    }
}