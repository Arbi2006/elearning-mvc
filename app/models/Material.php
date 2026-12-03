<?php
class Material extends Model
{
    protected string $table = 'materials';

    public function listForCourse(int $courseId): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.*, u.full_name AS uploader
             FROM materials m JOIN users u ON u.id = m.uploaded_by
             WHERE m.course_id = ? AND m.deleted_at IS NULL
             ORDER BY m.created_at DESC, m.id DESC"
        );
        $stmt->execute([$courseId]);
        return $stmt->fetchAll();
    }

    /** Materi aktif pada kuliah yang juga aktif. */
    public function findActive(int $id)
    {
        $stmt = $this->db->prepare(
            "SELECT m.* FROM materials m JOIN courses c ON c.id = m.course_id
             WHERE m.id = ? AND m.deleted_at IS NULL AND c.deleted_at IS NULL"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $d): int
    {
        $this->db->prepare(
            "INSERT INTO materials (course_id, title, description, stored_name, original_name, mime, size, uploaded_by)
             VALUES (:course_id, :title, :description, :stored_name, :original_name, :mime, :size, :uploaded_by)"
        )->execute($d);
        return (int) $this->db->lastInsertId();
    }

    public function softDelete(int $id): bool
    {
        return $this->db->prepare("UPDATE materials SET deleted_at = NOW() WHERE id = ?")->execute([$id]);
    }
}