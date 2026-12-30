<?php
require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/Database.php';

class NotificationModel extends Model
{
    public function create(
        int $userId,
        string $title,
        string $message,
        string $actionUrl,
        string $actionLabel,
        string $dedupeKey
    ): void {
        $statement = mysqli_prepare(
            $this->db,
            'INSERT IGNORE INTO thongbao
                (user_id,title,message,action_url,action_label,dedupe_key)
             VALUES (?,?,?,?,?,?)'
        );
        if (!$statement) {
            throw new RuntimeException('Không thể chuẩn bị thông báo: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param(
            $statement,
            'isssss',
            $userId,
            $title,
            $message,
            $actionUrl,
            $actionLabel,
            $dedupeKey
        );
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể lưu thông báo: ' . $error);
        }
        mysqli_stmt_close($statement);
    }

    public function getLatestForUser(int $userId, int $limit = 8): array
    {
        $limit = max(1, min(20, $limit));
        $statement = mysqli_prepare(
            $this->db,
            "SELECT id,title,message,action_url,action_label,is_read,created_at
             FROM thongbao WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT ?"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể tải thông báo: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'ii', $userId, $limit);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải thông báo: ' . $error);
        }
        $result = mysqli_stmt_get_result($statement);
        $notifications = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
        mysqli_stmt_close($statement);
        return $notifications;
    }

    public function countUnreadForUser(int $userId): int
    {
        $statement = mysqli_prepare($this->db, 'SELECT COUNT(*) FROM thongbao WHERE user_id=? AND is_read=0');
        if (!$statement) {
            throw new RuntimeException('Không thể đếm thông báo: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'i', $userId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể đếm thông báo: ' . $error);
        }
        mysqli_stmt_bind_result($statement, $count);
        mysqli_stmt_fetch($statement);
        mysqli_stmt_close($statement);
        return (int)$count;
    }

    public function markRead(int $notificationId, int $userId): void
    {
        $statement = mysqli_prepare(
            $this->db,
            'UPDATE thongbao SET is_read=1 WHERE id=? AND user_id=?'
        );
        if (!$statement) {
            throw new RuntimeException('Không thể cập nhật thông báo: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'ii', $notificationId, $userId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể cập nhật thông báo: ' . $error);
        }
        mysqli_stmt_close($statement);
    }
}
