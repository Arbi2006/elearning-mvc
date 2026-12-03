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

    public function actions(): array
    {
        return $this->db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return array{data: array, current_page: int, total_pages: int, total_data: int} */
    public function paginate(int $limit, int $page, string $action = '', string $from = '', string $to = ''): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;
        $where = [];
        $params = [];

        if ($action !== '') { $where[] = "l.action = :action"; $params[':action'] = $action; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = "DATE(l.created_at) >= :from_d"; $params[':from_d'] = $from; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   { $where[] = "DATE(l.created_at) <= :to_d";   $params[':to_d'] = $to; }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM activity_logs l {$whereSql}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT l.*, u.username
             FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
             {$whereSql} ORDER BY l.id DESC LIMIT {$limit} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'current_page' => $page,
                'total_pages' => (int) ceil($total / max($limit, 1)), 'total_data' => $total];
    }
}