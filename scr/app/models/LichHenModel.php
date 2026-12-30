<?php
require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/NotificationModel.php';
require_once __DIR__ . '/../../includes/env.php';

class BookingConflictException extends RuntimeException
{
}

class LichHenModel extends Model
{
    private string $detailSelect =
        "SELECT l.*, u_bn.fullname AS ten_benhnhan, u_bn.phone,
                u_bn.email, u_bn.ngaysinh, u_bn.gender,
                u_bs.fullname AS ten_bacsi,
                ck.ten AS ten_chuyenkhoa,
                b.hoc_vi, b.noi_cong_tac, b.id AS bacsi_id,
                r.id AS refund_id, r.trang_thai AS refund_status,
                r.ly_do AS refund_reason, r.ma_giao_dich_hoan,
                (SELECT t.moi_truong FROM thanhtoan t
                 WHERE t.id_lichhen=l.id ORDER BY t.id DESC LIMIT 1) AS moi_truong_thanhtoan";

    private string $detailFrom =
        "FROM lichhen l
         LEFT JOIN users u_bn ON l.id_benhnhan=u_bn.id
         LEFT JOIN bacsi b    ON l.id_bacsi=b.id
         LEFT JOIN users u_bs ON b.user_id=u_bs.id
         LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
         LEFT JOIN hoan_tien r ON r.id_lichhen=l.id";

    public static function isValidBookingDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }

    public static function bookingWeekdayKey(DateTimeImmutable $date): string
    {
        $isoWeekday = (int)$date->format('N');

        return $isoWeekday === 7 ? 'CN' : (string)($isoWeekday + 1);
    }

    public static function reviewCommentLength(string $comment): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($comment, 'UTF-8');
        }
        $matches = [];
        $length = preg_match_all('/./us', $comment, $matches);
        return $length === false ? PHP_INT_MAX : $length;
    }

    public static function appointmentOrderBy(string $sort = 'newest'): string
    {
        $direction = $sort === 'oldest' ? 'ASC' : 'DESC';
        return "l.ngay_kham $direction, l.gio_kham $direction, l.id $direction";
    }

    public function expireUnpaidAppointments(
        ?int $patientId = null,
        ?int $doctorId = null,
        ?string $date = null
    ): int {
        $timeoutMinutes = filter_var(
            medbookEnv('APPOINTMENT_PAYMENT_TIMEOUT_MINUTES', '30'),
            FILTER_VALIDATE_INT
        );
        $timeoutMinutes = max(1, min(1440, $timeoutMinutes === false ? 30 : $timeoutMinutes));
        $conditions = [
            "trangthai='cho_thanh_toan'",
            "thanh_toan='chua_thanh_toan'",
            "created_at<=DATE_SUB(NOW(),INTERVAL {$timeoutMinutes} MINUTE)",
        ];
        $types = '';
        $values = [];
        if ($patientId !== null) {
            $conditions[] = 'id_benhnhan=?';
            $types .= 'i';
            $values[] = $patientId;
        }
        if ($doctorId !== null) {
            $conditions[] = 'id_bacsi=?';
            $types .= 'i';
            $values[] = $doctorId;
        }
        if ($date !== null && self::isValidBookingDate($date)) {
            $conditions[] = 'ngay_kham=?';
            $types .= 's';
            $values[] = $date;
        }
        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu kiểm tra lịch chưa thanh toán.');
        }
        try {
            $select = mysqli_prepare(
                $this->db,
                'SELECT id FROM lichhen WHERE ' . implode(' AND ', $conditions) . ' ORDER BY id FOR UPDATE'
            );
            if (!$select) {
                throw new RuntimeException('Không thể tìm lịch chưa thanh toán: ' . mysqli_error($this->db));
            }
            if ($types !== '') {
                $this->bindStatementValues($select, $types, $values);
            }
            if (!mysqli_stmt_execute($select)) {
                $error = mysqli_stmt_error($select);
                mysqli_stmt_close($select);
                throw new RuntimeException('Không thể tìm lịch chưa thanh toán: ' . $error);
            }
            $result = mysqli_stmt_get_result($select);
            $appointmentIds = [];
            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $appointmentIds[] = (int)$row['id'];
                }
            }
            mysqli_stmt_close($select);
            if ($appointmentIds === []) {
                mysqli_commit($this->db);
                return 0;
            }
            $placeholders = implode(',', array_fill(0, count($appointmentIds), '?'));
            $update = mysqli_prepare(
                $this->db,
                "UPDATE lichhen
                 SET trangthai='da_huy',ly_do_huy='Không hoàn tất thanh toán trong thời hạn cho phép.',
                     nguoi_huy='system',huy_luc=NOW()
                 WHERE id IN ($placeholders) AND trangthai='cho_thanh_toan'
                   AND thanh_toan='chua_thanh_toan'"
            );
            if (!$update) {
                throw new RuntimeException('Không thể hết hạn lịch chưa thanh toán.');
            }
            $idTypes = str_repeat('i', count($appointmentIds));
            $idsForUpdate = $appointmentIds;
            $this->bindStatementValues($update, $idTypes, $idsForUpdate);
            if (!mysqli_stmt_execute($update)) {
                $error = mysqli_stmt_error($update);
                mysqli_stmt_close($update);
                throw new RuntimeException('Không thể hết hạn lịch chưa thanh toán: ' . $error);
            }
            $expiredCount = mysqli_stmt_affected_rows($update);
            mysqli_stmt_close($update);

            $expirePayments = mysqli_prepare(
                $this->db,
                "UPDATE thanhtoan
                 SET trang_thai='het_han',ly_do_tu_choi='Lịch hẹn đã hết thời hạn thanh toán.'
                 WHERE id_lichhen IN ($placeholders) AND trang_thai='cho_xu_ly'"
            );
            if (!$expirePayments) {
                throw new RuntimeException('Không thể hết hạn giao dịch thanh toán.');
            }
            $idsForPayments = $appointmentIds;
            $this->bindStatementValues($expirePayments, $idTypes, $idsForPayments);
            if (!mysqli_stmt_execute($expirePayments)) {
                $error = mysqli_stmt_error($expirePayments);
                mysqli_stmt_close($expirePayments);
                throw new RuntimeException('Không thể hết hạn giao dịch thanh toán: ' . $error);
            }
            mysqli_stmt_close($expirePayments);
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất cập nhật lịch hết hạn.');
            }
            return max(0, (int)$expiredCount);
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    public function loadAvailableBookingSlots(
        int $doctorId,
        string $date,
        string $visitType
    ): array
    {
        $now = new DateTimeImmutable('now', medbookAppTimezone());
        if (
            $doctorId <= 0
            || !self::isValidBookingDate($date)
            || $date < $now->format('Y-m-d')
            || !in_array($visitType, ['tai_phong', 'truc_tuyen'], true)
        ) {
            return [];
        }

        $dateObject = new DateTimeImmutable($date, medbookAppTimezone());
        $weekday = self::bookingWeekdayKey($dateObject);
        $scheduleStatement = $this->pdo()->prepare(
            "SELECT gio_bat_dau, gio_ket_thuc
             FROM khunggio
             WHERE id_bacsi = ? AND thu_trong_tuan = ? AND loai = ? AND trangthai = 1
             ORDER BY gio_bat_dau"
        );
        $scheduleStatement->execute([$doctorId, $weekday, $visitType]);
        $scheduleRows = $scheduleStatement->fetchAll();

        if ($scheduleRows === []) {
            return [];
        }

        $bookingStatement = $this->pdo()->prepare(
            "SELECT TIME_FORMAT(gio_kham, '%H:%i'), COUNT(*)
             FROM lichhen
             WHERE id_bacsi = ? AND ngay_kham = ? AND trangthai <> 'da_huy'
             GROUP BY TIME(gio_kham)"
        );
        $bookingStatement->execute([$doctorId, $date]);
        $bookedCounts = [];
        foreach ($bookingStatement->fetchAll(PDO::FETCH_NUM) as $booking) {
            $bookedCounts[$booking[0]] = (int)$booking[1];
        }
        $minimumStartTime = $now->modify('+1 hour');
        $shifts = [];

        foreach ($scheduleRows as $schedule) {
            $startMinutes = ((int)substr($schedule['gio_bat_dau'], 0, 2) * 60) + (int)substr($schedule['gio_bat_dau'], 3, 2);
            $endMinutes = ((int)substr($schedule['gio_ket_thuc'], 0, 2) * 60) + (int)substr($schedule['gio_ket_thuc'], 3, 2);
            if ($endMinutes <= $startMinutes) {
                continue;
            }

            $shiftSlots = [];

            for ($slotStart = $startMinutes; $slotStart + 30 <= $endMinutes; $slotStart += 30) {
                $timeKey = sprintf('%02d:%02d', intdiv($slotStart, 60), $slotStart % 60);
                $slotTime = $timeKey . ':00';
                $slotDateTime = new DateTimeImmutable(
                    $date . ' ' . $timeKey,
                    medbookAppTimezone()
                );
                $isPast = $slotDateTime <= $now;
                $isTooSoon = !$isPast && $slotDateTime < $minimumStartTime;
                $isBooked = !empty($bookedCounts[$timeKey]);
                $available = !$isBooked && !$isPast && !$isTooSoon;

                $shiftSlots[] = [
                    'time' => $slotTime,
                    'label' => $timeKey . ' - ' . sprintf('%02d:%02d', intdiv($slotStart + 30, 60), ($slotStart + 30) % 60),
                    'available' => $available,
                    'reason' => $available
                        ? ''
                        : ($isBooked
                            ? 'Đã đặt'
                            : ($isPast ? 'Đã qua' : 'Cần đặt trước ít nhất 1 giờ')),
                ];
            }

            if ($shiftSlots !== []) {
                $shifts[] = [
                    'start' => substr($schedule['gio_bat_dau'], 0, 5),
                    'end' => substr($schedule['gio_ket_thuc'], 0, 5),
                    'slots' => $shiftSlots,
                ];
            }
        }

        return $shifts;
    }

    /** Lấy chi tiết lịch hẹn */
    public function findById(int $id): ?array
    {
        $statement = mysqli_prepare($this->db, "{$this->detailSelect} {$this->detailFrom} WHERE l.id=?");
        if (!$statement) {
            throw new RuntimeException('Không thể tải chi tiết lịch hẹn: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'i', $id);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải chi tiết lịch hẹn: ' . $error);
        }
        $result = mysqli_stmt_get_result($statement);
        $appointment = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($statement);
        return $appointment ?: null;
    }

    public function findPatientPaymentDetails(int $id, int $patientId): ?array
    {
        return $this->fetchOne(
            "SELECT l.*, u_bs.fullname AS ten_bacsi,
                    u_bn.fullname AS ten_benhnhan,
                    u_bn.phone AS phone_benhnhan, u_bn.email AS email_benhnhan,
                    ck.ten AS ten_ck, b.hoc_vi, b.noi_cong_tac
             FROM lichhen l
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             LEFT JOIN users u_bn ON l.id_benhnhan=u_bn.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE l.id=$id AND l.id_benhnhan=$patientId"
        );
    }

    /** Lấy lịch hẹn thuộc bệnh nhân */
    public function findByPatient(int $userId, string $filter = 'all', string $sort = 'newest'): array
    {
        $where = "WHERE l.id_benhnhan=$userId";
        if ($filter === 'sapden')
            $where .= " AND l.trangthai IN ('cho_thanh_toan','cho_xac_nhan','da_xac_nhan') AND l.ngay_kham>=CURDATE()";
        if ($filter === 'hoantatnh')
            $where .= " AND l.trangthai='hoan_thanh'";
        if ($filter === 'dahuy')
            $where .= " AND l.trangthai='da_huy'";

        return $this->fetchAll(
            "{$this->detailSelect} {$this->detailFrom}
             $where ORDER BY " . self::appointmentOrderBy($sort)
        );
    }

    public function findForPatientPage(
        int $userId,
        string $filter = 'all',
        string $search = '',
        string $visitType = 'all',
        int $limit = 6,
        int $offset = 0,
        string $sort = 'newest'
    ): array {
        [$where, $types, $values] = $this->buildPatientPageConditions($userId, $filter, $search, $visitType);
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $orderBy = self::appointmentOrderBy($sort);
        $statement = mysqli_prepare(
            $this->db,
            "SELECT l.*, u.fullname AS ten_bacsi, ck.ten AS ten_chuyenkhoa,
                    t.phuong_thuc AS phuong_thuc_thanhtoan,
                    t.trang_thai AS trangthai_thanhtoan,
                    t.moi_truong AS moi_truong_thanhtoan,
                    r.id AS refund_id, r.trang_thai AS refund_status,
                    r.ly_do AS refund_reason, r.ma_giao_dich_hoan
             FROM lichhen l
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u ON b.user_id=u.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             LEFT JOIN hoan_tien r ON r.id_lichhen=l.id
             LEFT JOIN thanhtoan t ON t.id = (
                 SELECT MAX(t2.id) FROM thanhtoan t2 WHERE t2.id_lichhen=l.id
             )
             $where
             ORDER BY $orderBy
             LIMIT ? OFFSET ?"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể tải lịch hẹn: ' . mysqli_error($this->db));
        }
        $types .= 'ii';
        $values[] = $limit;
        $values[] = $offset;
        $this->bindStatementValues($statement, $types, $values);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải lịch hẹn: ' . $error);
        }
        $result = mysqli_stmt_get_result($statement);
        if ($result === false) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể đọc lịch hẹn: ' . $error);
        }
        $appointments = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_free_result($result);
        mysqli_stmt_close($statement);
        return $appointments;
    }

    public function countForPatientPage(
        int $userId,
        string $filter = 'all',
        string $search = '',
        string $visitType = 'all'
    ): int {
        [$where, $types, $values] = $this->buildPatientPageConditions($userId, $filter, $search, $visitType);
        $statement = mysqli_prepare(
            $this->db,
            "SELECT COUNT(*)
             FROM lichhen l
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u ON b.user_id=u.id
             $where"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể đếm lịch hẹn: ' . mysqli_error($this->db));
        }
        $this->bindStatementValues($statement, $types, $values);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể đếm lịch hẹn: ' . $error);
        }
        mysqli_stmt_bind_result($statement, $total);
        mysqli_stmt_fetch($statement);
        mysqli_stmt_close($statement);
        return (int)$total;
    }

    private function buildPatientPageConditions(
        int $userId,
        string $filter,
        string $search,
        string $visitType
    ): array {
        $where = 'WHERE l.id_benhnhan = ?';
        $types = 'i';
        $values = [$userId];
        if ($filter === 'sapden') {
            $where .= " AND l.trangthai IN ('cho_thanh_toan','cho_xac_nhan','da_xac_nhan') AND l.ngay_kham >= CURDATE()";
        } elseif ($filter === 'hoantatnh') {
            $where .= " AND l.trangthai = 'hoan_thanh'";
        } elseif ($filter === 'dahuy') {
            $where .= " AND l.trangthai = 'da_huy'";
        }
        if ($visitType !== 'all') {
            $where .= ' AND l.loai_kham = ?';
            $types .= 's';
            $values[] = $visitType;
        }
        if ($search !== '') {
            $where .= ' AND (l.ma_lichhen LIKE ? OR u.fullname LIKE ?)';
            $searchPattern = '%' . $search . '%';
            $types .= 'ss';
            $values[] = $searchPattern;
            $values[] = $searchPattern;
        }
        return [$where, $types, $values];
    }

    private function bindStatementValues(mysqli_stmt $statement, string $types, array &$values): void
    {
        $arguments = [$types];
        foreach ($values as &$value) {
            $arguments[] = &$value;
        }
        unset($value);
        if (!call_user_func_array([$statement, 'bind_param'], $arguments)) {
            throw new RuntimeException('Không thể gắn tham số truy vấn lịch hẹn.');
        }
    }

    public function getPatientAppointmentSummary(int $userId): array
    {
        $statement = mysqli_prepare(
            $this->db,
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN trangthai IN ('cho_thanh_toan','cho_xac_nhan','da_xac_nhan')
                        AND ngay_kham >= CURDATE() THEN 1 ELSE 0 END), 0) AS upcoming,
                    COALESCE(SUM(CASE WHEN trangthai='da_xac_nhan' THEN 1 ELSE 0 END), 0) AS confirmed,
                    COALESCE(SUM(CASE WHEN trangthai='hoan_thanh' THEN 1 ELSE 0 END), 0) AS completed,
                    COALESCE(SUM(CASE WHEN trangthai='da_huy' THEN 1 ELSE 0 END), 0) AS cancelled
             FROM lichhen WHERE id_benhnhan = ?"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể đếm lịch hẹn: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'i', $userId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể đếm lịch hẹn: ' . $error);
        }
        mysqli_stmt_bind_result($statement, $total, $upcoming, $confirmed, $completed, $cancelled);
        mysqli_stmt_fetch($statement);
        mysqli_stmt_close($statement);
        return [
            'total' => (int)$total,
            'upcoming' => (int)$upcoming,
            'confirmed' => (int)$confirmed,
            'completed' => (int)$completed,
            'cancelled' => (int)$cancelled,
        ];
    }

    public function getPatientAppointmentDays(int $userId, int $year, int $month): array
    {
        $statement = mysqli_prepare(
            $this->db,
            "SELECT DISTINCT DAY(ngay_kham) AS day FROM lichhen
             WHERE id_benhnhan = ? AND YEAR(ngay_kham) = ?
             AND MONTH(ngay_kham) = ? AND trangthai <> 'da_huy'"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể tải ngày có lịch hẹn: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'iii', $userId, $year, $month);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải ngày có lịch hẹn: ' . $error);
        }
        mysqli_stmt_bind_result($statement, $day);
        $days = [];
        while (mysqli_stmt_fetch($statement)) {
            $days[] = (int)$day;
        }
        mysqli_stmt_close($statement);
        return $days;
    }

    public function cancelForPatient(int $id, int $userId, string $reason): bool
    {
        $statement = mysqli_prepare(
            $this->db,
            "UPDATE lichhen SET trangthai='da_huy', ly_do_huy=?,nguoi_huy='benhnhan',huy_luc=NOW()
             WHERE id = ? AND id_benhnhan = ?
             AND trangthai IN ('cho_thanh_toan','cho_xac_nhan','da_xac_nhan')"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể hủy lịch hẹn: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'sii', $reason, $id, $userId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể hủy lịch hẹn: ' . $error);
        }
        $cancelled = mysqli_stmt_affected_rows($statement) === 1;
        mysqli_stmt_close($statement);
        return $cancelled;
    }

    public function hasReview(int $appointmentId): bool
    {
        $statement = mysqli_prepare($this->db, 'SELECT id FROM danhgia WHERE id_lichhen = ? LIMIT 1');
        if (!$statement) {
            throw new RuntimeException('Không thể kiểm tra đánh giá: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'i', $appointmentId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể kiểm tra đánh giá: ' . $error);
        }
        mysqli_stmt_store_result($statement);
        $hasReview = mysqli_stmt_num_rows($statement) > 0;
        mysqli_stmt_close($statement);
        return $hasReview;
    }

    public function getReviewRatingsByAppointmentIds(int $patientId, array $appointmentIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $appointmentIds)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = mysqli_prepare(
            $this->db,
            "SELECT id_lichhen, so_sao FROM danhgia
             WHERE id_benhnhan = ? AND id_lichhen IN ($placeholders)"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể tải trạng thái đánh giá: ' . mysqli_error($this->db));
        }
        $types = 'i' . str_repeat('i', count($ids));
        $values = array_merge([$types, $patientId], $ids);
        $references = [];
        foreach ($values as $key => &$value) {
            $references[$key] = &$value;
        }
        unset($value);
        if (!call_user_func_array([$statement, 'bind_param'], $references) || !mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải trạng thái đánh giá: ' . $error);
        }
        mysqli_stmt_bind_result($statement, $appointmentId, $rating);
        $ratings = [];
        while (mysqli_stmt_fetch($statement)) {
            $ratings[(int)$appointmentId] = (int)$rating;
        }
        mysqli_stmt_close($statement);
        return $ratings;
    }

    public function createReview(int $appointmentId, int $patientId, int $doctorId, int $stars, string $comment): bool
    {
        $commentLength = self::reviewCommentLength($comment);
        if ($stars < 1 || $stars > 5 || $commentLength > 300) {
            throw new InvalidArgumentException('Đánh giá cần từ 1 đến 5 sao và nhận xét tối đa 300 ký tự.');
        }
        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu giao dịch đánh giá.');
        }

        try {
            $appointmentStatement = mysqli_prepare(
                $this->db,
                "SELECT id_bacsi FROM lichhen
                 WHERE id = ? AND id_benhnhan = ? AND trangthai = 'hoan_thanh'
                 FOR UPDATE"
            );
            if (!$appointmentStatement) {
                throw new RuntimeException('Không thể xác nhận lịch hẹn: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param($appointmentStatement, 'ii', $appointmentId, $patientId);
            if (!mysqli_stmt_execute($appointmentStatement)) {
                $error = mysqli_stmt_error($appointmentStatement);
                mysqli_stmt_close($appointmentStatement);
                throw new RuntimeException('Không thể xác nhận lịch hẹn: ' . $error);
            }
            mysqli_stmt_bind_result($appointmentStatement, $actualDoctorId);
            $appointmentIsValid = mysqli_stmt_fetch($appointmentStatement);
            mysqli_stmt_close($appointmentStatement);
            if (!$appointmentIsValid || (int)$actualDoctorId !== $doctorId) {
                mysqli_commit($this->db);
                return false;
            }

            $existingStatement = mysqli_prepare(
                $this->db,
                'SELECT id FROM danhgia WHERE id_lichhen = ? LIMIT 1 FOR UPDATE'
            );
            if (!$existingStatement) {
                throw new RuntimeException('Không thể kiểm tra đánh giá: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param($existingStatement, 'i', $appointmentId);
            if (!mysqli_stmt_execute($existingStatement)) {
                $error = mysqli_stmt_error($existingStatement);
                mysqli_stmt_close($existingStatement);
                throw new RuntimeException('Không thể kiểm tra đánh giá: ' . $error);
            }
            mysqli_stmt_store_result($existingStatement);
            $alreadyReviewed = mysqli_stmt_num_rows($existingStatement) > 0;
            mysqli_stmt_close($existingStatement);
            if ($alreadyReviewed) {
                mysqli_commit($this->db);
                return false;
            }

            $insertStatement = mysqli_prepare(
                $this->db,
                'INSERT INTO danhgia (id_lichhen, id_benhnhan, id_bacsi, so_sao, nhan_xet)
                 VALUES (?, ?, ?, ?, ?)'
            );
            if (!$insertStatement) {
                throw new RuntimeException('Không thể lưu đánh giá: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param(
                $insertStatement,
                'iiiis',
                $appointmentId,
                $patientId,
                $doctorId,
                $stars,
                $comment
            );
            if (!mysqli_stmt_execute($insertStatement)) {
                $error = mysqli_stmt_error($insertStatement);
                mysqli_stmt_close($insertStatement);
                throw new RuntimeException('Không thể lưu đánh giá: ' . $error);
            }
            $created = mysqli_stmt_affected_rows($insertStatement) === 1;
            mysqli_stmt_close($insertStatement);
            $ratingStatement = mysqli_prepare(
                $this->db,
                'UPDATE bacsi
                 SET diem_danh_gia = COALESCE(
                     (SELECT ROUND(AVG(so_sao), 1) FROM danhgia WHERE id_bacsi = ?),
                     0
                 )
                 WHERE id = ?'
            );
            if (!$ratingStatement) {
                throw new RuntimeException('Không thể cập nhật điểm đánh giá: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param($ratingStatement, 'ii', $doctorId, $doctorId);
            if (!mysqli_stmt_execute($ratingStatement)) {
                $error = mysqli_stmt_error($ratingStatement);
                mysqli_stmt_close($ratingStatement);
                throw new RuntimeException('Không thể cập nhật điểm đánh giá: ' . $error);
            }
            mysqli_stmt_close($ratingStatement);
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất giao dịch đánh giá.');
            }
            return $created;
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    /** Lấy lịch hẹn thuộc bác sĩ */
    public function findByDoctor(int $bacsiId, string $filter = 'all', string $sort = 'newest'): array
    {
        $where = "WHERE l.id_bacsi=$bacsiId";
        if ($filter === 'cho_thanh_toan') $where .= " AND l.trangthai='cho_thanh_toan'";
        if ($filter === 'sap_toi') $where .= " AND l.trangthai='da_xac_nhan' AND l.ngay_kham>=CURDATE()";
        if ($filter === 'hom_nay')      $where .= " AND l.ngay_kham=CURDATE() AND l.trangthai='da_xac_nhan'";
        if ($filter === 'hoan_thanh')   $where .= " AND l.trangthai='hoan_thanh'";
        if ($filter === 'da_huy')       $where .= " AND l.trangthai='da_huy'";

        return $this->fetchAll(
            "{$this->detailSelect} {$this->detailFrom}
             $where ORDER BY " . self::appointmentOrderBy($sort)
        );
    }

    private function doctorFilterParts(
        int $bacsiId,
        string $filter,
        string $search = '',
        string $dateFilter = 'all',
        string $typeFilter = 'all'
    ): array {
        $where = ['l.id_bacsi=?'];
        $types = 'i';
        $values = [$bacsiId];
        if ($filter === 'sap_toi') {
            $where[] = "l.trangthai='da_xac_nhan' AND l.ngay_kham>CURDATE()";
        } elseif ($filter === 'hom_nay') {
            $where[] = "l.trangthai='da_xac_nhan' AND l.ngay_kham=CURDATE()";
        } elseif ($filter === 'hoan_thanh') {
            $where[] = "l.trangthai='hoan_thanh'";
        } elseif ($filter === 'da_huy') {
            $where[] = "l.trangthai='da_huy'";
        }
        if ($search !== '') {
            $where[] = '(u_bn.fullname LIKE ? OR l.ma_lichhen LIKE ?)';
            $pattern = '%' . $search . '%';
            $types .= 'ss';
            $values[] = $pattern;
            $values[] = $pattern;
        }
        if ($dateFilter === 'today') {
            $where[] = 'l.ngay_kham=CURDATE()';
        } elseif ($dateFilter === 'week') {
            $where[] = 'l.ngay_kham BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)';
        }
        if (in_array($typeFilter, ['tai_phong', 'truc_tuyen'], true)) {
            $where[] = 'l.loai_kham=?';
            $types .= 's';
            $values[] = $typeFilter;
        }
        return ['WHERE ' . implode(' AND ', $where), $types, $values];
    }

    public function countForDoctor(
        int $bacsiId,
        string $filter,
        string $search = '',
        string $dateFilter = 'all',
        string $typeFilter = 'all'
    ): int {
        [$where, $types, $values] = $this->doctorFilterParts($bacsiId, $filter, $search, $dateFilter, $typeFilter);
        $statement = mysqli_prepare(
            $this->db,
            "SELECT COUNT(*) AS total
             FROM lichhen l
             LEFT JOIN users u_bn ON l.id_benhnhan=u_bn.id
             $where"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể đếm lịch hẹn bác sĩ: ' . mysqli_error($this->db));
        }
        $this->bindStatementValues($statement, $types, $values);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể đếm lịch hẹn bác sĩ: ' . $error);
        }
        $result = mysqli_stmt_get_result($statement);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($statement);
        return (int)($row['total'] ?? 0);
    }

    public function findForDoctor(
        int $bacsiId,
        string $filter,
        string $search = '',
        string $dateFilter = 'all',
        string $typeFilter = 'all',
        string $sort = 'newest',
        int $limit = 8,
        int $offset = 0
    ): array {
        [$where, $types, $values] = $this->doctorFilterParts($bacsiId, $filter, $search, $dateFilter, $typeFilter);
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $types .= 'ii';
        $values[] = $limit;
        $values[] = $offset;
        $statement = mysqli_prepare(
            $this->db,
            "{$this->detailSelect} {$this->detailFrom}
             $where ORDER BY " . self::appointmentOrderBy($sort) . " LIMIT ? OFFSET ?"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể tải lịch hẹn bác sĩ: ' . mysqli_error($this->db));
        }
        $this->bindStatementValues($statement, $types, $values);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải lịch hẹn bác sĩ: ' . $error);
        }
        $result = mysqli_stmt_get_result($statement);
        $appointments = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
        mysqli_stmt_close($statement);
        return $appointments;
    }

    public function getDoctorAppointmentSummary(int $bacsiId): array
    {
        $statement = mysqli_prepare(
            $this->db,
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN trangthai='cho_thanh_toan' THEN 1 ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN trangthai='da_xac_nhan' AND ngay_kham>CURDATE() THEN 1 ELSE 0 END), 0) AS confirmed,
                    COALESCE(SUM(CASE WHEN trangthai='da_xac_nhan' AND ngay_kham=CURDATE() THEN 1 ELSE 0 END), 0) AS today,
                    COALESCE(SUM(CASE WHEN trangthai='hoan_thanh' THEN 1 ELSE 0 END), 0) AS completed,
                    COALESCE(SUM(CASE WHEN trangthai='da_huy' THEN 1 ELSE 0 END), 0) AS cancelled
             FROM lichhen WHERE id_bacsi=?"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể tải thống kê lịch hẹn: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'i', $bacsiId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải thống kê lịch hẹn: ' . $error);
        }
        $result = mysqli_stmt_get_result($statement);
        $summary = $result ? mysqli_fetch_assoc($result) : [];
        mysqli_stmt_close($statement);
        return $summary ?: [];
    }

    public function cancelForDoctor(int $id, int $bacsiId, string $reason): bool
    {
        $reason = trim($reason);
        $length = self::reviewCommentLength($reason);
        if ($length < 10 || $length > 300) {
            throw new InvalidArgumentException('Lý do hủy phải từ 10 đến 300 ký tự.');
        }
        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu giao dịch hủy lịch.');
        }
        try {
            $appointmentStatement = mysqli_prepare(
                $this->db,
                "SELECT l.id_benhnhan,l.ma_lichhen,l.ngay_kham,l.gio_kham,l.trangthai,
                        u.fullname AS ten_bacsi
                 FROM lichhen l
                 LEFT JOIN bacsi b ON b.id=l.id_bacsi
                 LEFT JOIN users u ON u.id=b.user_id
                 WHERE l.id=? AND l.id_bacsi=? FOR UPDATE"
            );
            if (!$appointmentStatement) {
                throw new RuntimeException('Không thể khóa lịch hẹn: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param($appointmentStatement, 'ii', $id, $bacsiId);
            if (!mysqli_stmt_execute($appointmentStatement)) {
                $error = mysqli_stmt_error($appointmentStatement);
                mysqli_stmt_close($appointmentStatement);
                throw new RuntimeException('Không thể tải lịch hẹn: ' . $error);
            }
            $result = mysqli_stmt_get_result($appointmentStatement);
            $appointment = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($appointmentStatement);
            if (!$appointment || $appointment['trangthai'] !== 'da_xac_nhan') {
                mysqli_rollback($this->db);
                return false;
            }

            $paymentStatement = mysqli_prepare(
                $this->db,
                "SELECT id,so_tien,moi_truong FROM thanhtoan
                 WHERE id_lichhen=? AND trang_thai='thanh_cong'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            if (!$paymentStatement) {
                throw new RuntimeException('Không thể tải giao dịch đã thanh toán: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param($paymentStatement, 'i', $id);
            if (!mysqli_stmt_execute($paymentStatement)) {
                $error = mysqli_stmt_error($paymentStatement);
                mysqli_stmt_close($paymentStatement);
                throw new RuntimeException('Không thể tải giao dịch đã thanh toán: ' . $error);
            }
            $paymentResult = mysqli_stmt_get_result($paymentStatement);
            $payment = $paymentResult ? mysqli_fetch_assoc($paymentResult) : null;
            mysqli_stmt_close($paymentStatement);
            if (!$payment) {
                mysqli_rollback($this->db);
                throw new RuntimeException('Không tìm thấy giao dịch đã thanh toán để hoàn tiền.');
            }

            $existingRefund = mysqli_prepare(
                $this->db,
                'SELECT id FROM hoan_tien WHERE id_lichhen=? LIMIT 1 FOR UPDATE'
            );
            if (!$existingRefund) {
                throw new RuntimeException('Không thể kiểm tra yêu cầu hoàn tiền.');
            }
            mysqli_stmt_bind_param($existingRefund, 'i', $id);
            if (!mysqli_stmt_execute($existingRefund)) {
                $error = mysqli_stmt_error($existingRefund);
                mysqli_stmt_close($existingRefund);
                throw new RuntimeException('Không thể kiểm tra yêu cầu hoàn tiền: ' . $error);
            }
            mysqli_stmt_store_result($existingRefund);
            $refundExists = mysqli_stmt_num_rows($existingRefund) > 0;
            mysqli_stmt_close($existingRefund);
            if ($refundExists) {
                mysqli_rollback($this->db);
                return false;
            }

            $isSandbox = ($payment['moi_truong'] ?? '') === 'thu_nghiem';
            $refundStatus = $isSandbox ? 'da_hoan_tien' : 'cho_xu_ly';
            $paymentStatus = $isSandbox ? 'hoan_tien' : 'cho_hoan_tien';
            $paidAmount = (float)$payment['so_tien'];
            $updateAppointment = mysqli_prepare(
                $this->db,
                "UPDATE lichhen SET trangthai='da_huy',ly_do_huy=?,nguoi_huy='bacsi',
                        huy_luc=NOW(),thanh_toan=?
                 WHERE id=? AND id_bacsi=? AND trangthai='da_xac_nhan'"
            );
            if (!$updateAppointment) {
                throw new RuntimeException('Không thể chuẩn bị hủy lịch hẹn.');
            }
            mysqli_stmt_bind_param($updateAppointment, 'ssii', $reason, $paymentStatus, $id, $bacsiId);
            if (!mysqli_stmt_execute($updateAppointment)) {
                $error = mysqli_stmt_error($updateAppointment);
                mysqli_stmt_close($updateAppointment);
                throw new RuntimeException('Không thể hủy lịch hẹn: ' . $error);
            }
            $cancelled = mysqli_stmt_affected_rows($updateAppointment) === 1;
            mysqli_stmt_close($updateAppointment);
            if (!$cancelled) {
                mysqli_rollback($this->db);
                return false;
            }

            $insertRefund = mysqli_prepare(
                $this->db,
                'INSERT INTO hoan_tien (id_lichhen,id_thanhtoan,so_tien,ly_do,trang_thai)
                 VALUES (?,?,?,?,?)'
            );
            if (!$insertRefund) {
                throw new RuntimeException('Không thể tạo bản ghi hoàn tiền.');
            }
            $paymentId = (int)$payment['id'];
            mysqli_stmt_bind_param(
                $insertRefund,
                'iidss',
                $id,
                $paymentId,
                $paidAmount,
                $reason,
                $refundStatus
            );
            if (!mysqli_stmt_execute($insertRefund)) {
                $error = mysqli_stmt_error($insertRefund);
                mysqli_stmt_close($insertRefund);
                throw new RuntimeException('Không thể tạo bản ghi hoàn tiền: ' . $error);
            }
            $refundId = (int)mysqli_stmt_insert_id($insertRefund);
            mysqli_stmt_close($insertRefund);

            $updatePayment = mysqli_prepare(
                $this->db,
                'UPDATE thanhtoan SET trang_thai=? WHERE id=? AND trang_thai=\'thanh_cong\''
            );
            if (!$updatePayment) {
                throw new RuntimeException('Không thể cập nhật trạng thái thanh toán.');
            }
            mysqli_stmt_bind_param($updatePayment, 'si', $paymentStatus, $paymentId);
            if (!mysqli_stmt_execute($updatePayment)) {
                $error = mysqli_stmt_error($updatePayment);
                mysqli_stmt_close($updatePayment);
                throw new RuntimeException('Không thể cập nhật trạng thái thanh toán: ' . $error);
            }
            mysqli_stmt_close($updatePayment);

            $patientName = (string)($appointment['ten_bacsi'] ?? 'bác sĩ');
            $appointmentDate = date('d/m/Y', strtotime($appointment['ngay_kham']))
                . ' ' . date('H:i', strtotime($appointment['gio_kham']));
            $message = 'Lịch khám ' . $appointment['ma_lichhen'] . ' ngày ' . $appointmentDate
                . ' với ' . $patientName . ' đã bị hủy do bác sĩ có việc đột xuất. Lý do: '
                . $reason . '. Số tiền ' . number_format($paidAmount, 0, ',', '.') . ' đ sẽ được hoàn lại.';
            $notificationModel = new NotificationModel();
            $notificationModel->create(
                (int)$appointment['id_benhnhan'],
                'Lịch khám đã bị hủy',
                $message,
                '/CN/tim-bac-si.php',
                'Đặt lịch mới',
                'appointment-cancelled-' . $id
            );
            if ($isSandbox) {
                $notificationModel->create(
                    (int)$appointment['id_benhnhan'],
                    'Đã hoàn tiền',
                    'Khoản hoàn tiền ' . number_format($paidAmount, 0, ',', '.') . ' đ cho lịch '
                        . $appointment['ma_lichhen'] . ' đã được ghi nhận.',
                    '/CN/lich-hen.php',
                    'Xem lịch hẹn',
                    'refund-completed-' . $refundId
                );
            }
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất giao dịch hủy và hoàn tiền.');
            }
            return true;
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    public function completeForDoctor(int $id, int $bacsiId): bool
    {
        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu cập nhật lịch hẹn.');
        }
        try {
            $statement = mysqli_prepare(
                $this->db,
                "UPDATE lichhen SET trangthai='hoan_thanh'
                 WHERE id=? AND id_bacsi=? AND trangthai='da_xac_nhan'"
            );
            if (!$statement) {
                throw new RuntimeException('Không thể chuẩn bị cập nhật trạng thái lịch hẹn: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param($statement, 'ii', $id, $bacsiId);
            if (!mysqli_stmt_execute($statement)) {
                $error = mysqli_stmt_error($statement);
                mysqli_stmt_close($statement);
                throw new RuntimeException('Không thể cập nhật trạng thái lịch hẹn: ' . $error);
            }
            $updated = mysqli_stmt_affected_rows($statement) === 1;
            mysqli_stmt_close($statement);
            if (!$updated) {
                mysqli_rollback($this->db);
                return false;
            }

            $visitCount = mysqli_prepare($this->db, 'UPDATE bacsi SET so_luot_kham=so_luot_kham+1 WHERE id=?');
            if (!$visitCount) {
                throw new RuntimeException('Không thể cập nhật số lượt khám: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param($visitCount, 'i', $bacsiId);
            if (!mysqli_stmt_execute($visitCount)) {
                $error = mysqli_stmt_error($visitCount);
                mysqli_stmt_close($visitCount);
                throw new RuntimeException('Không thể cập nhật số lượt khám: ' . $error);
            }
            mysqli_stmt_close($visitCount);
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất cập nhật lịch hẹn.');
            }
            return true;
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    /** Thống kê lịch hẹn của bệnh nhân */
    public function countByPatient(int $userId): array
    {
        $stats = [];
        $stats['tong'] = (int)$this->fetchOne(
            "SELECT COUNT(*) as t FROM lichhen WHERE id_benhnhan=$userId"
        )['t'];
        $stats['cho_xac_nhan'] = (int)$this->fetchOne(
            "SELECT COUNT(*) as t FROM lichhen WHERE id_benhnhan=$userId AND trangthai='cho_thanh_toan'"
        )['t'];
        $stats['sap_den'] = (int)$this->fetchOne(
            "SELECT COUNT(*) as t FROM lichhen WHERE id_benhnhan=$userId AND trangthai='da_xac_nhan' AND ngay_kham>=CURDATE()"
        )['t'];
        $stats['da_kham'] = (int)$this->fetchOne(
            "SELECT COUNT(*) as t FROM lichhen WHERE id_benhnhan=$userId AND trangthai='hoan_thanh'"
        )['t'];
        return $stats;
    }

    /** Thống kê cho bác sĩ */
    public function countByDoctor(int $bacsiId): array
    {
        $stats = [];
        $stats['tong']        = (int)$this->fetchOne("SELECT COUNT(*) as t FROM lichhen WHERE id_bacsi=$bacsiId")['t'];
        $stats['cho_duyet']   = (int)$this->fetchOne("SELECT COUNT(*) as t FROM lichhen WHERE id_bacsi=$bacsiId AND trangthai='cho_thanh_toan'")['t'];
        $stats['hom_nay']     = (int)$this->fetchOne("SELECT COUNT(*) as t FROM lichhen WHERE id_bacsi=$bacsiId AND ngay_kham=CURDATE() AND trangthai='da_xac_nhan'")['t'];
        $stats['hoan_thanh']  = (int)$this->fetchOne("SELECT COUNT(*) as t FROM lichhen WHERE id_bacsi=$bacsiId AND trangthai='hoan_thanh'")['t'];
        return $stats;
    }

    /** Kiểm tra trùng lịch trước khi đặt */
    public function hasConflict(int $bacsiId, string $date, string $time): bool
    {
        return $this->hasConfirmedConflictForUpdate($bacsiId, $date, $time, 0);
    }

    /** Tạo lịch hẹn mới */
    public function create(array $data): int
    {
        $code = (string)$data['ma_lichhen'];
        $patientId = (int)$data['id_benhnhan'];
        $doctorId = (int)$data['id_bacsi'];
        $date = (string)$data['ngay_kham'];
        $time = (string)$data['gio_kham'];
        $visitType = (string)$data['loai_kham'];
        $symptoms = (string)($data['trieu_chung'] ?? '');
        $notes = (string)($data['ghi_chu'] ?? '');
        $fee = (float)$data['phi_kham'];
        $videoLink = !empty($data['link_video']) ? (string)$data['link_video'] : null;
        $statement = $this->pdo()->prepare(
            "INSERT INTO lichhen
             (ma_lichhen, id_benhnhan, id_bacsi, ngay_kham, gio_kham, loai_kham,
              trieu_chung, ghi_chu, phi_kham, link_video, trangthai)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'da_dat')"
        );
        $statement->execute([
            $code,
            $patientId,
            $doctorId,
            $date,
            $time,
            $visitType,
            $symptoms,
            $notes,
            $fee,
            $videoLink,
        ]);
        return (int)$this->pdo()->lastInsertId();
    }

    public function createBooking(array $data): int
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $doctorId = (int)$data['id_bacsi'];
            $date = (string)$data['ngay_kham'];
            $time = (string)$data['gio_kham'];
            $visitType = (string)$data['loai_kham'];
            $this->lockDoctorForBooking($pdo, $doctorId);

            if ($this->hasActiveSlotConflictForBooking($pdo, $doctorId, $date, $time)) {
                throw new BookingConflictException('Khung giờ vừa có người đặt, vui lòng chọn giờ khác.');
            }

            $matchingSlot = null;
            foreach ($this->loadAvailableBookingSlots($doctorId, $date, $visitType) as $shift) {
                foreach ($shift['slots'] as $slot) {
                    if ($slot['time'] === $time) {
                        $matchingSlot = $slot;
                        break 2;
                    }
                }
            }
            if ($matchingSlot === null) {
                throw new RuntimeException('Khung giờ không còn hợp lệ.');
            }
            if (!$matchingSlot['available']) {
                if ($matchingSlot['reason'] === 'Đã đặt') {
                    throw new BookingConflictException('Khung giờ vừa có người đặt, vui lòng chọn giờ khác.');
                }
                throw new RuntimeException('Khung giờ không còn hợp lệ.');
            }

            $appointmentId = $this->create($data);
            $pdo->commit();
            return $appointmentId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (
                $exception instanceof PDOException
                && (string)($exception->errorInfo[1] ?? '') === '1062'
                && strpos((string)($exception->errorInfo[2] ?? ''), 'uq_lichhen_active_slot') !== false
            ) {
                throw new BookingConflictException(
                    'Khung giờ vừa có người đặt, vui lòng chọn giờ khác.',
                    0,
                    $exception
                );
            }
            throw $exception;
        }
    }

    private function lockDoctorForBooking(PDO $pdo, int $doctorId): void
    {
        $statement = $pdo->prepare('SELECT id FROM bacsi WHERE id = ? FOR UPDATE');
        $statement->execute([$doctorId]);
        if ($statement->fetchColumn() === false) {
            throw new RuntimeException('Không tìm thấy bác sĩ cần đặt lịch.');
        }
    }

    private function hasActiveSlotConflictForBooking(
        PDO $pdo,
        int $doctorId,
        string $date,
        string $time
    ): bool {
        $statement = $pdo->prepare(
            "SELECT id
             FROM lichhen
             WHERE id_bacsi = ? AND ngay_kham = ? AND gio_kham = ?
               AND trangthai <> 'da_huy'
             LIMIT 1
             FOR UPDATE"
        );
        $statement->execute([$doctorId, $date, $time]);
        return $statement->fetchColumn() !== false;
    }

    public function lockDoctorForScheduling(int $doctorId): void
    {
        $statement = mysqli_prepare($this->db, 'SELECT id FROM bacsi WHERE id = ? FOR UPDATE');
        if (!$statement) {
            throw new RuntimeException('Không thể khóa lịch bác sĩ: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'i', $doctorId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể khóa lịch bác sĩ: ' . $error);
        }
        mysqli_stmt_store_result($statement);
        $doctorExists = mysqli_stmt_num_rows($statement) === 1;
        mysqli_stmt_close($statement);
        if (!$doctorExists) {
            throw new RuntimeException('Không tìm thấy bác sĩ cần đặt lịch.');
        }
    }

    public function hasConfirmedConflictForUpdate(
        int $doctorId,
        string $date,
        string $time,
        int $excludeAppointmentId
    ): bool {
        $statement = mysqli_prepare(
            $this->db,
            "SELECT id FROM lichhen
             WHERE id_bacsi = ? AND ngay_kham = ?
             AND gio_kham < ADDTIME(?, '01:00:00')
             AND ADDTIME(gio_kham, '01:00:00') > ?
             AND trangthai = 'da_xac_nhan' AND id <> ?
             LIMIT 1 FOR UPDATE"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể kiểm tra lịch trùng: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'isssi', $doctorId, $date, $time, $time, $excludeAppointmentId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể kiểm tra lịch trùng: ' . $error);
        }
        mysqli_stmt_store_result($statement);
        $hasConflict = mysqli_stmt_num_rows($statement) > 0;
        mysqli_stmt_close($statement);
        return $hasConflict;
    }

    /** Cập nhật trạng thái */
    public function updateStatus(int $id, string $status, string $lyDo = ''): void
    {
        $s  = $this->esc($status);
        $ld = $this->esc($lyDo);
        $lyDoSql = !empty($ld) ? ",ly_do_huy='$ld'" : '';
        $this->execute("UPDATE lichhen SET trangthai='$s'$lyDoSql WHERE id=$id");
    }

    /** Đánh dấu hoàn thành + tăng lượt khám */
    public function complete(int $id, int $bacsiId): void
    {
        $this->execute("UPDATE lichhen SET trangthai='hoan_thanh' WHERE id=$id");
        $this->execute("UPDATE bacsi SET so_luot_kham=so_luot_kham+1 WHERE id=$bacsiId");
    }

    /** Lấy lịch hẹn video call */
    public function findForVideoCall(int $id, int $userId, string $role): ?array
    {
        $where = $role === 'bacsi'
            ? "AND b.user_id=$userId"
            : "AND l.id_benhnhan=$userId";

        return $this->fetchOne(
            "{$this->detailSelect} {$this->detailFrom}
             WHERE l.id=$id AND l.loai_kham='truc_tuyen'
             AND l.trangthai='da_xac_nhan'
             $where"
        );
    }

    /** Cập nhật link video */
    public function updateVideoLink(int $id, string $link): void
    {
        $l = $this->esc($link);
        $this->execute("UPDATE lichhen SET link_video='$l' WHERE id=$id");
    }

    /** Lấy lịch sắp tới cho dashboard bệnh nhân */
    public function getUpcoming(int $userId, int $limit = 5): array
    {
        return $this->fetchAll(
            "{$this->detailSelect} {$this->detailFrom}
             WHERE l.id_benhnhan=$userId
             AND l.trangthai IN ('cho_thanh_toan','cho_xac_nhan','da_xac_nhan')
             AND l.ngay_kham>=CURDATE()
             ORDER BY l.ngay_kham ASC, l.gio_kham ASC LIMIT $limit"
        );
    }

    /** Lấy lịch hôm nay cho dashboard bác sĩ */
    public function getTodayByDoctor(int $bacsiId): array
    {
        return $this->fetchAll(
            "{$this->detailSelect} {$this->detailFrom}
             WHERE l.id_bacsi=$bacsiId AND l.ngay_kham=CURDATE() AND l.trangthai='da_xac_nhan'
             ORDER BY l.gio_kham ASC"
        );
    }

    /** Lịch hẹn gần đây (admin) */
    public function getRecent(int $limit = 8): array
    {
        return $this->fetchAll(
            "{$this->detailSelect} {$this->detailFrom}
             ORDER BY l.created_at DESC LIMIT $limit"
        );
    }

    public function countTotal(): int
    {
        return (int)$this->fetchOne("SELECT COUNT(*) as t FROM lichhen")['t'];
    }

    public function countToday(): int
    {
        return (int)$this->fetchOne("SELECT COUNT(*) as t FROM lichhen WHERE ngay_kham=CURDATE()")['t'];
    }
}
