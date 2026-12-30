<?php
require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/Database.php';

class UserModel extends Model
{
    /** Tìm user theo username + password (MD5) để đăng nhập */
    public function findByCredentials(string $username, string $password): ?array
    {
        $u = $this->esc($username);
        $p = MD5($password);
        return $this->fetchOne(
            "SELECT * FROM users
             WHERE username='$u' AND password='$p' AND trangthai='hoatdong'"
        );
    }

    /** Tìm theo ID */
    public function findById(int $id): ?array
    {
        return $this->fetchOne("SELECT * FROM users WHERE id=$id");
    }

    public function findPatientContact(int $id): ?array
    {
        $statement = mysqli_prepare(
            $this->db,
            'SELECT fullname,phone,ngaysinh,gender FROM users WHERE id=?'
        );
        if (!$statement) {
            error_log('Unable to prepare patient contact query: ' . mysqli_error($this->db));
            throw new RuntimeException('Không thể tải thông tin bệnh nhân.');
        }
        if (!mysqli_stmt_bind_param($statement, 'i', $id) || !mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            error_log('Unable to execute patient contact query: ' . $error);
            throw new RuntimeException('Không thể tải thông tin bệnh nhân.');
        }

        $result = mysqli_stmt_get_result($statement);
        if (!$result) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            error_log('Unable to read patient contact query: ' . $error);
            throw new RuntimeException('Không thể tải thông tin bệnh nhân.');
        }

        $patient = mysqli_fetch_assoc($result) ?: null;
        mysqli_stmt_close($statement);
        return $patient;
    }

    /** Kiểm tra username/email đã tồn tại */
    public function existsByUsernameOrEmail(string $username, string $email): bool
    {
        $u = $this->esc($username);
        $e = $this->esc($email);
        $row = $this->fetchOne(
            "SELECT id FROM users WHERE username='$u' OR email='$e'"
        );
        return $row !== null;
    }

    /** Tạo tài khoản mới */
    public function create(array $data): int
    {
        $u    = $this->esc($data['username']);
        $p    = MD5($data['password']);
        $e    = $this->esc($data['email']);
        $fn   = $this->esc($data['fullname']);
        $ph   = $this->esc($data['phone'] ?? '');
        $g    = $this->esc($data['gender'] ?? 'Nam');
        $ns   = !empty($data['ngaysinh']) ? "'".$this->esc($data['ngaysinh'])."'" : "NULL";
        $role = $this->esc($data['role']);

        $this->execute(
            "INSERT INTO users (username, password, email, fullname, phone, gender, ngaysinh, role)
             VALUES ('$u','$p','$e','$fn','$ph','$g',$ns,'$role')"
        );
        return $this->lastInsertId();
    }

    /** Cập nhật last_login */
    public function updateLastLogin(int $id): void
    {
        $this->execute("UPDATE users SET last_login=NOW() WHERE id=$id");
    }

    /** Cập nhật thông tin cá nhân */
    public function updateProfile(int $id, array $data): bool
    {
        $fn   = $this->esc($data['fullname']);
        $ph   = $this->esc($data['phone'] ?? '');
        $g    = $this->esc($data['gender'] ?? 'Nam');
        $ns   = !empty($data['ngaysinh']) ? "'".$this->esc($data['ngaysinh'])."'" : "NULL";
        $da   = $this->esc($data['diachi'] ?? '');
        return $this->execute(
            "UPDATE users SET fullname='$fn',phone='$ph',gender='$g',
             ngaysinh=$ns,diachi='$da' WHERE id=$id"
        );
    }

    /** Đổi mật khẩu */
    public function updatePassword(int $id, string $newPassword): void
    {
        $p = MD5($newPassword);
        $this->execute("UPDATE users SET password='$p' WHERE id=$id");
    }

    public function verifyPassword(int $id, string $password): bool
    {
        $hashedPassword = MD5($password);
        return $this->fetchOne(
            "SELECT id FROM users WHERE id=$id AND password='$hashedPassword'"
        ) !== null;
    }

    /** Lấy danh sách bệnh nhân (admin) */
    public function getAllPatients(string $search = ''): array
    {
        $where = "WHERE u.role='benhnhan'";
        if (!empty($search)) {
            $s = $this->esc($search);
            $where .= " AND (u.fullname LIKE '%$s%' OR u.email LIKE '%$s%' OR u.phone LIKE '%$s%')";
        }
        return $this->fetchAll(
            "SELECT u.*,
                COUNT(l.id) as so_lichhen,
                SUM(CASE WHEN l.trangthai='hoan_thanh' THEN 1 ELSE 0 END) as da_kham
             FROM users u
             LEFT JOIN lichhen l ON u.id=l.id_benhnhan
             $where
             GROUP BY u.id ORDER BY u.created_at DESC"
        );
    }

    /** Khóa/mở tài khoản */
    public function countByRole(string $role): int
    {
        $role = $this->esc($role);
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM users WHERE role='$role'");
        return (int)($row['total'] ?? 0);
    }

    public function getAdminPatientSummary(): array
    {
        return $this->fetchOne(
            "SELECT COUNT(DISTINCT u.id) AS total,
                    SUM(CASE WHEN u.trangthai='hoatdong' THEN 1 ELSE 0 END) AS active_users,
                    COUNT(l.id) AS appointments,
                    SUM(CASE WHEN l.trangthai='hoan_thanh' THEN 1 ELSE 0 END) AS completed
             FROM users u
             LEFT JOIN lichhen l ON u.id=l.id_benhnhan
             WHERE u.role='benhnhan'"
        ) ?? ['total' => 0, 'active_users' => 0, 'appointments' => 0, 'completed' => 0];
    }

    public function countAdminPatients(string $search, string $status): int
    {
        $where = $this->adminPatientWhere($search, $status);
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM users u $where");
        return (int)($row['total'] ?? 0);
    }

    public function getAdminPatients(
        string $search,
        string $status,
        int $limit,
        int $offset
    ): array {
        $where = $this->adminPatientWhere($search, $status);
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        return $this->fetchAll(
            "SELECT u.*,
                    COUNT(l.id) AS so_lichhen,
                    SUM(CASE WHEN l.trangthai='hoan_thanh' THEN 1 ELSE 0 END) AS da_kham
             FROM users u
             LEFT JOIN lichhen l ON u.id=l.id_benhnhan
             $where
             GROUP BY u.id
             ORDER BY u.created_at DESC
             LIMIT $limit OFFSET $offset"
        );
    }

    public function toggleStatus(int $id, string $role): bool
    {
        if (!in_array($role, ['benhnhan', 'bacsi'], true)) {
            throw new InvalidArgumentException('Vai trò không hợp lệ để thay đổi trạng thái tài khoản.');
        }

        $role = $this->esc($role);
        $user = $this->fetchOne("SELECT trangthai FROM users WHERE id=$id AND role='$role'");
        if (!$user) {
            return false;
        }

        $newStatus = $user['trangthai'] === 'hoatdong' ? 'khoa' : 'hoatdong';
        $this->execute(
            "UPDATE users SET trangthai='$newStatus' WHERE id=$id AND role='$role'"
        );
        return $this->affectedRows() === 1;
    }

    private function adminPatientWhere(string $search, string $status): string
    {
        $conditions = ["u.role='benhnhan'"];
        if ($search !== '') {
            $term = $this->esc($search);
            $conditions[] = "(u.fullname LIKE '%$term%' OR u.email LIKE '%$term%' OR u.phone LIKE '%$term%')";
        }
        if (in_array($status, ['hoatdong', 'khoa'], true)) {
            $safeStatus = $this->esc($status);
            $conditions[] = "u.trangthai='$safeStatus'";
        }
        return 'WHERE ' . implode(' AND ', $conditions);
    }
}
