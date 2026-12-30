<?php
require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/Database.php';

class BacSiModel extends Model
{
    private string $baseSelect = "SELECT b.*, u.fullname, u.phone, u.email, u.gender,
        u.trangthai AS user_status, u.id AS uid, u.created_at AS ngay_dk,
        ck.ten AS ten_chuyenkhoa, ck.icon AS icon_ck";

    private string $baseFrom = "FROM bacsi b
        LEFT JOIN users u ON b.user_id=u.id
        LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id";

    /** Lấy thông tin bác sĩ theo user_id */
    public function findByUserId(int $userId): ?array
    {
        return $this->fetchOne(
            "SELECT b.*, u.fullname, u.phone, ck.ten AS ten_chuyenkhoa
             FROM bacsi b
             LEFT JOIN users u ON b.user_id=u.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE b.user_id=$userId"
        );
    }

    /** Lấy thông tin bác sĩ theo id bacsi */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            "{$this->baseSelect} {$this->baseFrom} WHERE b.id=$id"
        );
    }

    /** Lấy chi tiết bác sĩ cho trang đặt lịch */
    public function findActiveById(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT b.*, u.fullname, u.phone, u.email,
                    ck.ten AS ten_chuyenkhoa, ck.icon AS icon_ck
             FROM bacsi b
             LEFT JOIN users u ON b.user_id=u.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE b.id=$id AND b.xac_thuc='da_xac_thuc' AND u.trangthai='hoatdong'"
        );
    }

    public function getWorkingSchedule(int $id): array
    {
        return $this->fetchAll(
            "SELECT thu_trong_tuan, gio_bat_dau, gio_ket_thuc, loai
             FROM khunggio
             WHERE id_bacsi=$id AND trangthai=1
             ORDER BY thu_trong_tuan, gio_bat_dau"
        );
    }

    public function countReviews(int $id): int
    {
        $statement = mysqli_prepare($this->db, 'SELECT COUNT(*) FROM danhgia WHERE id_bacsi = ?');
        if (!$statement) {
            throw new RuntimeException('Không thể đếm đánh giá: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'i', $id);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể đếm đánh giá: ' . $error);
        }
        mysqli_stmt_bind_result($statement, $count);
        mysqli_stmt_fetch($statement);
        mysqli_stmt_close($statement);
        return (int)$count;
    }

    public function getRecentReviews(int $id, int $limit = 5): array
    {
        $limit = max(1, $limit);
        $statement = mysqli_prepare(
            $this->db,
            'SELECT so_sao, nhan_xet, created_at
             FROM danhgia WHERE id_bacsi = ?
             ORDER BY created_at DESC LIMIT ?'
        );
        if (!$statement) {
            throw new RuntimeException('Không thể tải đánh giá: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'ii', $id, $limit);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải đánh giá: ' . $error);
        }
        mysqli_stmt_bind_result($statement, $stars, $comment, $createdAt);
        $reviews = [];
        while (mysqli_stmt_fetch($statement)) {
            $reviews[] = [
                'so_sao' => $stars,
                'nhan_xet' => $comment,
                'created_at' => $createdAt,
            ];
        }
        mysqli_stmt_close($statement);
        return $reviews;
    }

    /** Danh sách bác sĩ đã xác thực cho trang tìm kiếm */
    public function search(array $filters = []): array
    {
        $where = "WHERE b.xac_thuc='da_xac_thuc' AND u.trangthai='hoatdong'";

        if (!empty($filters['search'])) {
            $s = $this->esc($filters['search']);
            $where .= " AND (u.fullname LIKE '%$s%' OR ck.ten LIKE '%$s%' OR b.noi_cong_tac LIKE '%$s%')";
        }
        if (!empty($filters['chuyenkhoa'])) {
            $ck = (int)$filters['chuyenkhoa'];
            $where .= " AND b.id_chuyenkhoa=$ck";
        }
        if (!empty($filters['loai'])) {
            $l = $this->esc($filters['loai']);
            $where .= " AND EXISTS (SELECT 1 FROM khunggio kg WHERE kg.id_bacsi=b.id AND kg.loai='$l' AND kg.trangthai=1)";
        }
        if (!empty($filters['gia_max'])) {
            $g = (int)$filters['gia_max'];
            $where .= " AND b.gia_kham<=$g";
        }

        return $this->fetchAll(
            "SELECT b.*, u.fullname, u.phone, u.email, u.gender,
                    ck.ten AS ten_chuyenkhoa, ck.icon AS icon_ck,
                    (SELECT COUNT(*) FROM danhgia d WHERE d.id_bacsi = b.id) AS so_luot_danh_gia
             FROM bacsi b
             LEFT JOIN users u ON b.user_id=u.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             $where
             ORDER BY b.diem_danh_gia DESC, b.so_luot_kham DESC"
        );
    }

    public function getFeaturedForHome(int $limit = 4): array
    {
        $statement = mysqli_prepare(
            $this->db,
            "SELECT b.id, b.kinh_nghiem, b.gia_kham, b.diem_danh_gia, b.so_luot_kham,
                    u.fullname, u.avatar, ck.ten AS ten_chuyenkhoa,
                    COUNT(d.id) AS so_luot_danh_gia
             FROM bacsi b
             INNER JOIN users u ON u.id=b.user_id AND u.trangthai='hoatdong'
             LEFT JOIN chuyenkhoa ck ON ck.id=b.id_chuyenkhoa
             LEFT JOIN danhgia d ON d.id_bacsi=b.id
             WHERE b.xac_thuc='da_xac_thuc'
             GROUP BY b.id, b.kinh_nghiem, b.gia_kham, b.diem_danh_gia,
                      b.so_luot_kham, u.fullname, u.avatar, ck.ten
             ORDER BY (COUNT(d.id) > 0) DESC, b.diem_danh_gia DESC,
                      b.so_luot_kham DESC, COUNT(d.id) DESC, b.id ASC
             LIMIT ?"
        );
        if (!$statement) {
            error_log('BacSiModel::getFeaturedForHome prepare failed: ' . mysqli_error($this->db));
            throw new RuntimeException('Không thể tải danh sách bác sĩ nổi bật.');
        }

        $limit = max(1, min(4, $limit));
        if (!mysqli_stmt_bind_param($statement, 'i', $limit) || !mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            error_log('BacSiModel::getFeaturedForHome query failed: ' . $error);
            throw new RuntimeException('Không thể tải danh sách bác sĩ nổi bật.');
        }

        $result = mysqli_stmt_get_result($statement);
        if (!$result) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            error_log('BacSiModel::getFeaturedForHome result failed: ' . $error);
            throw new RuntimeException('Không thể tải danh sách bác sĩ nổi bật.');
        }

        $doctors = $result->fetch_all(MYSQLI_ASSOC);
        mysqli_stmt_close($statement);
        return $doctors;
    }

    /** Danh sách tất cả bác sĩ (admin) */
    public function getAll(string $filter = 'all'): array
    {
        $where = "WHERE u.role='bacsi'";
        if ($filter === 'cho_duyet')   $where .= " AND b.xac_thuc='cho_duyet'";
        if ($filter === 'da_xac_thuc') $where .= " AND b.xac_thuc='da_xac_thuc'";
        return $this->fetchAll(
            "{$this->baseSelect} {$this->baseFrom} $where ORDER BY b.created_at DESC"
        );
    }

    public function getAdminSummary(): array
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN b.xac_thuc='cho_duyet' THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN b.xac_thuc='da_xac_thuc' THEN 1 ELSE 0 END) AS verified,
                    SUM(CASE WHEN u.trangthai='hoatdong' THEN 1 ELSE 0 END) AS active_users
             FROM bacsi b
             LEFT JOIN users u ON b.user_id=u.id"
        ) ?? ['total' => 0, 'pending' => 0, 'verified' => 0, 'active_users' => 0];
    }

    public function getPendingForDashboard(int $limit = 3): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT b.*, u.fullname, u.email, u.phone, ck.ten AS ten_ck
             FROM bacsi b
             LEFT JOIN users u ON b.user_id=u.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE b.xac_thuc='cho_duyet'
             ORDER BY b.created_at ASC
             LIMIT $limit"
        );
    }

    public function countAdminList(
        string $filter,
        string $search,
        int $specialtyId,
        string $accountStatus
    ): int {
        $where = $this->adminListWhere($filter, $search, $specialtyId, $accountStatus);
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM bacsi b
             LEFT JOIN users u ON b.user_id=u.id
             $where"
        );
        return (int)($row['total'] ?? 0);
    }

    public function getAdminList(
        string $filter,
        string $search,
        int $specialtyId,
        string $accountStatus,
        int $limit,
        int $offset
    ): array {
        $where = $this->adminListWhere($filter, $search, $specialtyId, $accountStatus);
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        return $this->fetchAll(
            "SELECT b.*, u.fullname, u.email, u.phone,
                    u.trangthai AS user_status, u.id AS uid, u.created_at AS ngay_dk,
                    ck.ten AS ten_ck
             FROM bacsi b
             LEFT JOIN users u ON b.user_id=u.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             $where
             ORDER BY b.created_at DESC
             LIMIT $limit OFFSET $offset"
        );
    }

    private function adminListWhere(
        string $filter,
        string $search,
        int $specialtyId,
        string $accountStatus
    ): string {
        $conditions = ["u.role='bacsi'"];
        if ($filter === 'cho_duyet') {
            $conditions[] = "b.xac_thuc='cho_duyet'";
        } elseif ($filter === 'da_xac_thuc') {
            $conditions[] = "b.xac_thuc='da_xac_thuc'";
        }
        if ($search !== '') {
            $term = $this->esc($search);
            $conditions[] = "(u.fullname LIKE '%$term%' OR u.email LIKE '%$term%')";
        }
        if ($specialtyId > 0) {
            $conditions[] = "b.id_chuyenkhoa=$specialtyId";
        }
        if (in_array($accountStatus, ['hoatdong', 'khoa'], true)) {
            $status = $this->esc($accountStatus);
            $conditions[] = "u.trangthai='$status'";
        }
        return 'WHERE ' . implode(' AND ', $conditions);
    }

    /** Tạo bản ghi bacsi khi đăng ký */
    public function createForUser(int $userId): void
    {
        $this->execute(
            "INSERT INTO bacsi (user_id, xac_thuc) VALUES ($userId,'cho_duyet')"
        );
    }

    /** Lấy hoặc tạo bản ghi bacsi */
    public function getOrCreate(int $userId): array
    {
        $bs = $this->findByUserId($userId);
        if (!$bs) {
            $this->createForUser($userId);
            $bs = $this->findByUserId($userId);
        }
        return $bs;
    }

    /** Cập nhật hồ sơ chuyên môn */
    public function updateProfile(int $id, array $data): void
    {
        $hv  = $this->esc($data['hoc_vi'] ?? '');
        $ck  = (int)($data['id_chuyenkhoa'] ?? 0);
        $nct = $this->esc($data['noi_cong_tac'] ?? '');
        $kn  = (int)($data['kinh_nghiem'] ?? 0);
        $gk  = (float)($data['gia_kham'] ?? 0);
        $mt  = $this->esc($data['mo_ta'] ?? '');
        $this->execute(
            "UPDATE bacsi SET hoc_vi='$hv',id_chuyenkhoa=$ck,noi_cong_tac='$nct',
             kinh_nghiem=$kn,gia_kham=$gk,mo_ta='$mt' WHERE id=$id"
        );
    }

    /** Xác thực / từ chối */
    public function setVerification(int $id, string $status): void
    {
        $s = $this->esc($status);
        $this->execute("UPDATE bacsi SET xac_thuc='$s' WHERE id=$id");
    }

    /** Tăng số lượt khám */
    public function incrementVisits(int $id): void
    {
        $this->execute("UPDATE bacsi SET so_luot_kham=so_luot_kham+1 WHERE id=$id");
    }

    /** Cập nhật điểm đánh giá */
    public function updateRating(int $id): void
    {
        $statement = mysqli_prepare(
            $this->db,
            'UPDATE bacsi
             SET diem_danh_gia = COALESCE(
                 (SELECT ROUND(AVG(so_sao), 1) FROM danhgia WHERE id_bacsi = ?),
                 0
             )
             WHERE id = ?'
        );
        if (!$statement) {
            throw new RuntimeException('Không thể cập nhật điểm đánh giá: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'ii', $id, $id);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể cập nhật điểm đánh giá: ' . $error);
        }
        mysqli_stmt_close($statement);
    }

    /** Khung giờ làm việc */
    public function getKhungGio(int $bacsiId): array
    {
        return $this->fetchAll(
            "SELECT * FROM khunggio WHERE id_bacsi=$bacsiId AND trangthai=1
             ORDER BY thu_trong_tuan, gio_bat_dau"
        );
    }

    public function getAllKhungGio(int $bacsiId): array
    {
        return $this->fetchAll(
            "SELECT * FROM khunggio WHERE id_bacsi=$bacsiId
             ORDER BY thu_trong_tuan, gio_bat_dau"
        );
    }

    public function findKhungGio(int $id, int $bacsiId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM khunggio WHERE id=$id AND id_bacsi=$bacsiId LIMIT 1"
        );
    }

    public function hasKhungGioOverlap(
        int $bacsiId,
        string $thu,
        string $start,
        string $end,
        int $excludeId = 0
    ): bool {
        $day = $this->esc($thu);
        $startTime = $this->esc($start);
        $endTime = $this->esc($end);
        return $this->fetchOne(
            "SELECT id FROM khunggio
             WHERE id_bacsi=$bacsiId AND thu_trong_tuan='$day' AND trangthai=1
             AND id<>$excludeId AND '$startTime'<gio_ket_thuc AND '$endTime'>gio_bat_dau
             LIMIT 1"
        ) !== null;
    }

    public function updateKhungGio(int $id, int $bacsiId, array $data): void
    {
        $thu  = $this->esc($data['thu']);
        $gbd  = $this->esc($data['gio_bat_dau']);
        $gkt  = $this->esc($data['gio_ket_thuc']);
        $loai = $this->esc($data['loai']);
        $slot = (int)$data['so_slot'];
        $this->execute(
            "UPDATE khunggio
             SET thu_trong_tuan='$thu',gio_bat_dau='$gbd',gio_ket_thuc='$gkt',loai='$loai',so_slot=$slot
             WHERE id=$id AND id_bacsi=$bacsiId"
        );
    }

    public function addKhungGio(int $bacsiId, array $data): void
    {
        $thu  = $this->esc($data['thu']);
        $gbd  = $this->esc($data['gio_bat_dau']);
        $gkt  = $this->esc($data['gio_ket_thuc']);
        $loai = $this->esc($data['loai']);
        $slot = max(1, (int)($data['so_slot'] ?? 10));
        $this->execute(
            "INSERT INTO khunggio (id_bacsi,thu_trong_tuan,gio_bat_dau,gio_ket_thuc,loai,so_slot)
             VALUES ($bacsiId,'$thu','$gbd','$gkt','$loai',$slot)"
        );
    }

    public function deleteKhungGio(int $kgId, int $bacsiId): void
    {
        $this->execute("DELETE FROM khunggio WHERE id=$kgId AND id_bacsi=$bacsiId");
    }
}
