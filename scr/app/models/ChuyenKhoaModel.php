<?php
require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/Database.php';

class ChuyenKhoaModel extends Model
{
    public function getAll(): array
    {
        return $this->fetchAll(
            "SELECT ck.*, COUNT(b.id) AS so_bacsi
             FROM chuyenkhoa ck
             LEFT JOIN bacsi b ON ck.id=b.id_chuyenkhoa AND b.xac_thuc='da_xac_thuc'
             WHERE ck.trangthai=1
             GROUP BY ck.id ORDER BY ck.ten"
        );
    }

    public function countActive(): int
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM chuyenkhoa WHERE trangthai=1");
        return (int)($row['total'] ?? 0);
    }

    public function getActivePage(int $limit, int $offset): array
    {
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        return $this->fetchAll(
            "SELECT ck.*, COUNT(b.id) AS so_bacsi
             FROM chuyenkhoa ck
             LEFT JOIN bacsi b ON ck.id=b.id_chuyenkhoa AND b.xac_thuc='da_xac_thuc'
             WHERE ck.trangthai=1
             GROUP BY ck.id
             ORDER BY ck.ten
             LIMIT $limit OFFSET $offset"
        );
    }

    public function getActive(): array
    {
        return $this->fetchAll("SELECT * FROM chuyenkhoa WHERE trangthai=1 ORDER BY ten");
    }

    public function getHomeDirectory(int $limit = 10): array
    {
        $statement = $this->prepareAndExecute(
            "SELECT ck.id, ck.ten, ck.icon,
                    COALESCE(NULLIF(ck.mo_ta, ''), NULLIF(ck.mota, ''), '') AS mota,
                    COALESCE(doctor_counts.so_bacsi, 0) AS so_bacsi
             FROM chuyenkhoa ck
             LEFT JOIN (
                 SELECT b.id_chuyenkhoa, COUNT(*) AS so_bacsi
                 FROM bacsi b
                 INNER JOIN users u ON u.id=b.user_id AND u.trangthai='hoatdong'
                 WHERE b.xac_thuc='da_xac_thuc'
                 GROUP BY b.id_chuyenkhoa
             ) doctor_counts ON doctor_counts.id_chuyenkhoa=ck.id
            WHERE ck.trangthai=1
             ORDER BY ck.ten
             LIMIT ?",
            'i',
            [max(1, min(10, $limit))],
            'getHomeDirectory'
        );
        $result = $this->resultOrThrow($statement, 'getHomeDirectory');
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        return $rows;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->prepareAndExecute(
            'SELECT * FROM chuyenkhoa WHERE id=?',
            'i',
            [$id],
            'findById'
        );
        $result = $this->resultOrThrow($statement, 'findById');
        $row = $result->fetch_assoc() ?: null;
        $statement->close();
        return $row;
    }

    public function getAdminStats(): array
    {
        $statement = $this->prepareAndExecute(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(ck.trangthai=1), 0) AS active,
                    COALESCE(SUM(ck.trangthai=0), 0) AS hidden,
                    COALESCE(SUM((SELECT COUNT(*) FROM bacsi b WHERE b.id_chuyenkhoa=ck.id)=0), 0) AS without_doctors
             FROM chuyenkhoa ck",
            '',
            [],
            'getAdminStats'
        );
        $result = $this->resultOrThrow($statement, 'getAdminStats');
        $stats = $result->fetch_assoc() ?: [];
        $statement->close();
        return [
            'total' => (int)($stats['total'] ?? 0),
            'active' => (int)($stats['active'] ?? 0),
            'hidden' => (int)($stats['hidden'] ?? 0),
            'without_doctors' => (int)($stats['without_doctors'] ?? 0),
        ];
    }

    public function countAdminList(string $search, string $status): int
    {
        $statement = $this->prepareAndExecute(
            "SELECT COUNT(*) AS total
             FROM chuyenkhoa ck
             WHERE (?='' OR ck.ten LIKE CONCAT('%', ?, '%'))
               AND (?='all' OR (?='active' AND ck.trangthai=1) OR (?='hidden' AND ck.trangthai=0))",
            'sssss',
            [$search, $search, $status, $status, $status],
            'countAdminList'
        );
        $result = $this->resultOrThrow($statement, 'countAdminList');
        $row = $result->fetch_assoc() ?: [];
        $statement->close();
        return (int)($row['total'] ?? 0);
    }

    public function getAdminPage(string $search, string $status, string $sort, int $limit, int $offset): array
    {
        $orderBy = $sort === 'doctors' ? 'so_bacsi DESC, ck.ten ASC' : 'ck.ten ASC';
        $statement = $this->prepareAndExecute(
            "SELECT ck.id, ck.ten, COALESCE(NULLIF(ck.mota, ''), ck.mo_ta, '') AS mota,
                    ck.icon, ck.trangthai, ck.created_at, ck.updated_at,
                    COALESCE(doctor_counts.so_bacsi, 0) AS so_bacsi
             FROM chuyenkhoa ck
             LEFT JOIN (
                 SELECT id_chuyenkhoa, COUNT(*) AS so_bacsi
                 FROM bacsi
                 GROUP BY id_chuyenkhoa
             ) doctor_counts ON doctor_counts.id_chuyenkhoa=ck.id
             WHERE (?='' OR ck.ten LIKE CONCAT('%', ?, '%'))
               AND (?='all' OR (?='active' AND ck.trangthai=1) OR (?='hidden' AND ck.trangthai=0))
             ORDER BY $orderBy
             LIMIT ? OFFSET ?",
            'sssssii',
            [$search, $search, $status, $status, $status, max(1, $limit), max(0, $offset)],
            'getAdminPage'
        );
        $result = $this->resultOrThrow($statement, 'getAdminPage');
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        return $rows;
    }

    public function getNameList(): array
    {
        $statement = $this->prepareAndExecute(
            'SELECT id, ten FROM chuyenkhoa',
            '',
            [],
            'getNameList'
        );
        $result = $this->resultOrThrow($statement, 'getNameList');
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        return $rows;
    }

    public function nameExists(string $name, int $excludeId = 0): bool
    {
        $statement = $this->prepareAndExecute(
            'SELECT id FROM chuyenkhoa WHERE LOWER(TRIM(ten))=LOWER(TRIM(?)) AND id<>? LIMIT 1',
            'si',
            [$name, $excludeId],
            'nameExists'
        );
        $result = $this->resultOrThrow($statement, 'nameExists');
        $exists = $result->num_rows > 0;
        $statement->close();
        return $exists;
    }

    public function countDoctors(int $id): int
    {
        $statement = $this->prepareAndExecute(
            'SELECT COUNT(*) AS total FROM bacsi WHERE id_chuyenkhoa=?',
            'i',
            [$id],
            'countDoctors'
        );
        $result = $this->resultOrThrow($statement, 'countDoctors');
        $row = $result->fetch_assoc() ?: [];
        $statement->close();
        return (int)($row['total'] ?? 0);
    }

    public function getSearchOverview(int $id): ?array
    {
        $sql = "SELECT ck.id, ck.ten, ck.icon, ck.mo_ta, ck.benh_thuong_gap,
                       ck.khi_nao_nen_kham, ck.dich_vu,
                       COALESCE(stats.so_bacsi, 0) AS so_bacsi,
                       stats.gia_min, stats.gia_max, stats.kinh_nghiem_max
                FROM chuyenkhoa ck
                LEFT JOIN (
                    SELECT b.id_chuyenkhoa, COUNT(*) AS so_bacsi,
                           MIN(b.gia_kham) AS gia_min, MAX(b.gia_kham) AS gia_max,
                           MAX(b.kinh_nghiem) AS kinh_nghiem_max
                    FROM bacsi b
                    INNER JOIN users u ON u.id=b.user_id AND u.trangthai='hoatdong'
                    WHERE b.xac_thuc='da_xac_thuc'
                    GROUP BY b.id_chuyenkhoa
                ) stats ON stats.id_chuyenkhoa=ck.id
                WHERE ck.id=? AND ck.trangthai=1";
        $statement = $this->prepareAndExecute($sql, 'i', [$id], 'getSearchOverview');
        $result = $this->resultOrThrow($statement, 'getSearchOverview');
        $row = $result->fetch_assoc() ?: null;
        $statement->close();
        return $row;
    }

    public function create(array $data): void
    {
        $statement = $this->prepareAndExecute(
            'INSERT INTO chuyenkhoa (ten, mota, icon, mo_ta, benh_thuong_gap, khi_nao_nen_kham, dich_vu, trangthai)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'sssssssi',
            [
                $data['ten'],
                $data['mota'],
                $data['icon'],
                $data['mota'],
                $data['benh_thuong_gap'],
                $data['khi_nao_nen_kham'],
                $data['dich_vu'],
                (int)$data['trangthai'],
            ],
            'create'
        );
        $statement->close();
    }

    public function update(int $id, array $data): void
    {
        $statement = $this->prepareAndExecute(
            'UPDATE chuyenkhoa
             SET ten=?, mota=?, icon=?, mo_ta=?, benh_thuong_gap=?, khi_nao_nen_kham=?,
                 dich_vu=?, trangthai=?, updated_at=CURRENT_TIMESTAMP
             WHERE id=?',
            'sssssssii',
            [
                $data['ten'],
                $data['mota'],
                $data['icon'],
                $data['mota'],
                $data['benh_thuong_gap'],
                $data['khi_nao_nen_kham'],
                $data['dich_vu'],
                (int)$data['trangthai'],
                $id,
            ],
            'update'
        );
        $statement->close();
    }

    public function setStatus(int $id, int $status): void
    {
        $statement = $this->prepareAndExecute(
            'UPDATE chuyenkhoa SET trangthai=?, updated_at=CURRENT_TIMESTAMP WHERE id=?',
            'ii',
            [$status === 1 ? 1 : 0, $id],
            'setStatus'
        );
        $statement->close();
    }

    public function hide(int $id): void
    {
        $this->setStatus($id, 0);
    }

    private function prepareAndExecute(string $sql, string $types, array $params, string $operation): mysqli_stmt
    {
        $statement = $this->db->prepare($sql);
        if (!$statement) {
            error_log('ChuyenKhoaModel::' . $operation . ' prepare failed: ' . $this->db->error);
            throw new RuntimeException('Không thể tải hoặc lưu thông tin chuyên khoa.');
        }

        if ($types !== '') {
            $bindings = [$types];
            foreach ($params as $index => &$value) {
                $bindings[$index + 1] = &$value;
            }
            unset($value);
            $bound = call_user_func_array([$statement, 'bind_param'], $bindings);
        } else {
            $bound = true;
        }

        if (!$bound || !$statement->execute()) {
            error_log('ChuyenKhoaModel::' . $operation . ' query failed: ' . $statement->error);
            $statement->close();
            throw new RuntimeException('Không thể tải hoặc lưu thông tin chuyên khoa.');
        }

        return $statement;
    }

    private function resultOrThrow(mysqli_stmt $statement, string $operation): mysqli_result
    {
        $result = $statement->get_result();
        if ($result === false) {
            error_log('ChuyenKhoaModel::' . $operation . ' result failed: ' . $statement->error);
            $statement->close();
            throw new RuntimeException('Không thể tải dữ liệu chuyên khoa.');
        }
        return $result;
    }
}
