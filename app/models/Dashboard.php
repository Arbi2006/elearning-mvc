<?php
class Dashboard extends Model
{
    public function forUser(array $user): array
    {
        $id = (int) $user['id'];
        return match ($user['role']) {
            'admin'   => $this->admin(),
            'teacher' => $this->teacher($id),
            default   => $this->student($id),
        };
    }

    private function scalar(string $sql, array $params = [])
    {
        $s = $this->db->prepare($sql); $s->execute($params); return $s->fetchColumn();
    }

    private function rows(string $sql, array $params = []): array
    {
        $s = $this->db->prepare($sql); $s->execute($params); return $s->fetchAll();
    }

    private function admin(): array
    {
        return [
            'role'    => 'admin',
            'users'   => (int) $this->scalar("SELECT COUNT(*) FROM users"),
            'courses' => (int) $this->scalar("SELECT COUNT(*) FROM courses WHERE deleted_at IS NULL"),
            'files'   => (int) $this->scalar("SELECT (SELECT COUNT(*) FROM materials WHERE deleted_at IS NULL) + (SELECT COUNT(*) FROM submissions)"),
            'today'   => (int) $this->scalar("SELECT COUNT(*) FROM activity_logs WHERE DATE(created_at) = CURDATE()"),
            'recent'  => $this->rows("SELECT l.*, u.username FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 5"),
        ];
    }

    private function teacher(int $id): array
    {
        $base = "FROM submissions s
                 JOIN users u ON u.id = s.student_id
                 JOIN assignments a ON a.id = s.assignment_id AND a.deleted_at IS NULL
                 JOIN courses c ON c.id = a.course_id AND c.deleted_at IS NULL AND c.teacher_id = :t
                 WHERE s.score IS NULL";
        return [
            'role'     => 'teacher',
            'courses'  => (int) $this->scalar("SELECT COUNT(*) FROM courses WHERE teacher_id = ? AND deleted_at IS NULL", [$id]),
            'students' => (int) $this->scalar(
                "SELECT COUNT(DISTINCT e.student_id) FROM enrollments e
                 JOIN courses c ON c.id = e.course_id AND c.deleted_at IS NULL AND c.teacher_id = ?", [$id]),
            'toGrade'  => (int) $this->scalar("SELECT COUNT(*) {$base}", [':t' => $id]),
            'pending'  => $this->rows(
                "SELECT s.submitted_at, a.title, c.id AS course_id, u.full_name
                 {$base} ORDER BY s.submitted_at LIMIT 5", [':t' => $id]),
        ];
    }
    

    private function student(int $id): array
    {
        return [
            'role'     => 'student',
            'courses'  => (int) $this->scalar(
                "SELECT COUNT(*) FROM enrollments e JOIN courses c ON c.id = e.course_id AND c.deleted_at IS NULL
                 WHERE e.student_id = ?", [$id]),
            'avg'      => $this->scalar(
                "SELECT AVG(s.score / a.max_score * 100) FROM submissions s
                 JOIN assignments a ON a.id = s.assignment_id
                 WHERE s.student_id = ? AND s.score IS NOT NULL", [$id]),
            'upcoming' => $this->rows(
                "SELECT a.title, a.due_at, c.id AS course_id, c.name AS course_name, s.id AS submission_id
                 FROM assignments a
                 JOIN courses c ON c.id = a.course_id AND c.deleted_at IS NULL
                 JOIN enrollments e ON e.course_id = c.id AND e.student_id = :u1
                 LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = :u2
                 WHERE a.deleted_at IS NULL AND a.due_at >= NOW()
                 ORDER BY a.due_at LIMIT 5", [':u1' => $id, ':u2' => $id]),
        ];
    }
}