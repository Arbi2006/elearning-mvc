<?php
class ActivityLog extends Model
{
    protected string $table = 'activity_logs';

    public function record(?int $userId, string $action, ?string $detail = null): void
    {
        try {
            $this->db->prepare(
                "INSERT INTO activity_logs (user_id, action, detail, ip_address)
                 VALUES (:u, :a, :d, :ip)"
            )->execute([
                ':u'  => $userId,
                ':a'  => $action,
                ':d'  => $detail !== null ? mb_substr($detail, 0, 255) : null,
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (PDOException $e) {
            error_log('ActivityLog gagal: ' . $e->getMessage()); // log gagal tidak boleh merusak alur utama
        }
    }
}