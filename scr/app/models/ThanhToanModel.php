<?php
require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/NotificationModel.php';
require_once __DIR__ . '/LichHenModel.php';

class ThanhToanModel extends Model
{
    private const LEGACY_BOOKING_DRAFT =
        "(t.trang_thai='cho_xu_ly'
          AND t.phuong_thuc IN ('tien_mat','chuyen_khoan','gia_lap')
          AND (t.ma_giao_dich IS NULL OR t.ma_giao_dich='')
          AND (t.ma_giao_dich_ngan_hang IS NULL OR t.ma_giao_dich_ngan_hang='')
          AND t.updated_at IS NULL)";

    public function findByLichHen(int $lichHenId, int $userId): ?array
    {
        $stmt = mysqli_prepare(
            $this->db,
            "SELECT * FROM thanhtoan
             WHERE id_lichhen=? AND id_benhnhan=?
             ORDER BY (trang_thai='thanh_cong') DESC,id DESC LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể tải giao dịch thanh toán.');
        }

        mysqli_stmt_bind_param($stmt, 'ii', $lichHenId, $userId);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể tải giao dịch thanh toán.');
        }
        $result = mysqli_stmt_get_result($stmt);
        $payment = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
        return $payment ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = mysqli_prepare(
            $this->db,
            'SELECT t.*,l.id_bacsi,l.ngay_kham,l.gio_kham
             FROM thanhtoan t
             LEFT JOIN lichhen l ON l.id=t.id_lichhen
             WHERE t.id=?'
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể tải giao dịch thanh toán.');
        }
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể tải giao dịch thanh toán.');
        }
        $result = mysqli_stmt_get_result($stmt);
        $payment = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
        return $payment ?: null;
    }

    public function findByTransactionReference(string $transactionReference): ?array
    {
        $stmt = mysqli_prepare(
            $this->db,
            "SELECT t.*,l.ma_lichhen,l.id_bacsi,l.ngay_kham,l.gio_kham FROM thanhtoan t
             LEFT JOIN lichhen l ON l.id=t.id_lichhen
             WHERE t.ma_giao_dich=? OR t.ma_tham_chieu_cong_thanh_toan=?
             ORDER BY t.id DESC LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể tải giao dịch VNPay.');
        }
        mysqli_stmt_bind_param($stmt, 'ss', $transactionReference, $transactionReference);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể tải giao dịch VNPay.');
        }
        $result = mysqli_stmt_get_result($stmt);
        $payment = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
        return $payment ?: null;
    }

    public function hasSuccessfulPayment(int $lichHenId): bool
    {
        $stmt = mysqli_prepare(
            $this->db,
            "SELECT id FROM thanhtoan
             WHERE id_lichhen=? AND trang_thai='thanh_cong' LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể kiểm tra trạng thái thanh toán.');
        }
        mysqli_stmt_bind_param($stmt, 'i', $lichHenId);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể kiểm tra trạng thái thanh toán.');
        }
        $result = mysqli_stmt_get_result($stmt);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
        return $row !== null;
    }

    public function createOrUpdateQrPending(int $lichHenId, int $userId, float $soTien): int
    {
        (new LichHenModel())->expireUnpaidAppointments($userId);
        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu tạo yêu cầu thanh toán QR.');
        }

        try {
            $appointmentStatement = mysqli_prepare(
                $this->db,
                'SELECT id,thanh_toan,trangthai FROM lichhen WHERE id=? AND id_benhnhan=? FOR UPDATE'
            );
            if (!$appointmentStatement) {
                throw new RuntimeException('Không thể khóa lịch hẹn khi tạo yêu cầu thanh toán QR.');
            }
            mysqli_stmt_bind_param($appointmentStatement, 'ii', $lichHenId, $userId);
            if (!mysqli_stmt_execute($appointmentStatement)) {
                $error = mysqli_stmt_error($appointmentStatement);
                mysqli_stmt_close($appointmentStatement);
                throw new RuntimeException('Không thể tải lịch hẹn khi tạo yêu cầu thanh toán QR: ' . $error);
            }
            $appointmentResult = mysqli_stmt_get_result($appointmentStatement);
            $appointment = $appointmentResult ? mysqli_fetch_assoc($appointmentResult) : null;
            mysqli_stmt_close($appointmentStatement);
            if (!$appointment) {
                throw new RuntimeException('Không tìm thấy lịch hẹn thuộc bệnh nhân này.');
            }
            if (!in_array($appointment['trangthai'], ['cho_thanh_toan', 'cho_xac_nhan'], true)) {
                throw new RuntimeException('Lịch hẹn không còn hiệu lực để thanh toán.');
            }
            if (($appointment['thanh_toan'] ?? '') === 'da_thanh_toan') {
                throw new RuntimeException('Lịch hẹn đã được thanh toán thành công.');
            }
            if ($this->hasSuccessfulPayment($lichHenId)) {
                throw new RuntimeException('Lịch hẹn đã được thanh toán thành công.');
            }

            $existing = $this->findByLichHen($lichHenId, $userId);
            if ($existing
                && $existing['trang_thai'] === 'cho_xu_ly'
                && ($existing['moi_truong'] ?? 'thuc') === 'thu_nghiem') {
                throw new RuntimeException('Lịch hẹn đang có giao dịch VNPay Sandbox chưa được đối soát.');
            }
            if ($existing
                && $existing['trang_thai'] === 'cho_xu_ly'
                && ($existing['moi_truong'] ?? 'thuc') !== 'thu_nghiem'
                && ($existing['phuong_thuc'] ?? '') === 'qr_ngan_hang') {
                if (!mysqli_commit($this->db)) {
                    throw new RuntimeException('Không thể hoàn tất yêu cầu thanh toán QR.');
                }
                return (int)$existing['id'];
            }
            if ($existing
                && $existing['trang_thai'] === 'cho_xu_ly'
                && ($existing['moi_truong'] ?? 'thuc') !== 'thu_nghiem') {
                if (!$this->isLegacyUnsubmittedPaymentDraft($existing)) {
                    throw new RuntimeException('Lịch hẹn đã có giao dịch đang chờ xử lý.');
                }
                $this->execute(
                    "UPDATE thanhtoan SET phuong_thuc='qr_ngan_hang',moi_truong='thuc',
                     so_tien=$soTien,trang_thai='cho_xu_ly',ly_do_tu_choi=NULL,
                     ma_giao_dich=NULL,ma_giao_dich_ngan_hang=NULL,
                     ma_tham_chieu_cong_thanh_toan=NULL
                     WHERE id=" . (int)$existing['id']
                );
                if (!mysqli_commit($this->db)) {
                    throw new RuntimeException('Không thể hoàn tất yêu cầu thanh toán QR.');
                }
                return (int)$existing['id'];
            }

            $stmt = mysqli_prepare(
                $this->db,
                "INSERT INTO thanhtoan
                 (id_lichhen,id_benhnhan,so_tien,phuong_thuc,moi_truong,trang_thai)
                 VALUES (?,?,?,'qr_ngan_hang','thuc','cho_xu_ly')"
            );
            if (!$stmt) {
                throw new RuntimeException('Không thể tạo giao dịch QR.');
            }
            mysqli_stmt_bind_param($stmt, 'iid', $lichHenId, $userId, $soTien);
            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                throw new RuntimeException('Không thể tạo giao dịch QR.');
            }
            $id = (int)mysqli_stmt_insert_id($stmt);
            mysqli_stmt_close($stmt);
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất yêu cầu thanh toán QR.');
            }
            return $id;
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    public function markQrSubmitted(int $paymentId, int $userId, string $bankReference = ''): bool
    {
        $bankReference = trim($bankReference);
        if (strlen($bankReference) > 100) {
            throw new RuntimeException('Mã giao dịch chuyển khoản tối đa 100 ký tự.');
        }

        $stmt = mysqli_prepare(
            $this->db,
            "UPDATE thanhtoan
             SET trang_thai='cho_xu_ly',phuong_thuc='qr_ngan_hang',moi_truong='thuc',
                 ma_giao_dich_ngan_hang=CASE WHEN ?='' THEN ma_giao_dich_ngan_hang ELSE ? END,
                 ly_do_tu_choi=NULL
             WHERE id=? AND id_benhnhan=? AND trang_thai IN ('cho_xu_ly','that_bai')
               AND phuong_thuc='qr_ngan_hang' AND moi_truong='thuc'"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể chuẩn bị yêu cầu xác nhận chuyển khoản.');
        }
        mysqli_stmt_bind_param($stmt, 'ssii', $bankReference, $bankReference, $paymentId, $userId);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể gửi yêu cầu xác nhận chuyển khoản.');
        }
        $ok = mysqli_stmt_affected_rows($stmt) === 1;
        mysqli_stmt_close($stmt);
        if ($ok) {
            return true;
        }

        return $this->fetchOne(
            "SELECT id FROM thanhtoan
             WHERE id=$paymentId AND id_benhnhan=$userId
               AND phuong_thuc='qr_ngan_hang' AND moi_truong='thuc'
               AND trang_thai='cho_xu_ly'"
        ) !== null;
    }

    public function createOrUpdateSandboxPending(
        int $lichHenId,
        int $userId,
        float $soTien,
        string $transactionReference,
        string $transactionDate
    ): int {
        if (!preg_match('/^\d{14}$/', $transactionDate)) {
            throw new RuntimeException('Thời gian tạo giao dịch VNPay không hợp lệ.');
        }
        $transactionDateTime = DateTimeImmutable::createFromFormat(
            '!YmdHis',
            $transactionDate,
            new DateTimeZone('Asia/Ho_Chi_Minh')
        );
        if (!$transactionDateTime) {
            throw new RuntimeException('Thời gian tạo giao dịch VNPay không hợp lệ.');
        }

        (new LichHenModel())->expireUnpaidAppointments($userId);
        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu tạo giao dịch VNPay Sandbox.');
        }

        try {
            $appointmentStatement = mysqli_prepare(
                $this->db,
                "SELECT id,thanh_toan,trangthai FROM lichhen
                 WHERE id=? AND id_benhnhan=? FOR UPDATE"
            );
            if (!$appointmentStatement) {
                throw new RuntimeException('Không thể khóa lịch hẹn khi tạo giao dịch Sandbox.');
            }
            mysqli_stmt_bind_param($appointmentStatement, 'ii', $lichHenId, $userId);
            if (!mysqli_stmt_execute($appointmentStatement)) {
                mysqli_stmt_close($appointmentStatement);
                throw new RuntimeException('Không thể kiểm tra lịch hẹn khi tạo giao dịch Sandbox.');
            }
            $appointmentResult = mysqli_stmt_get_result($appointmentStatement);
            $appointment = $appointmentResult ? mysqli_fetch_assoc($appointmentResult) : null;
            mysqli_stmt_close($appointmentStatement);
            if (!$appointment) {
                throw new RuntimeException('Không tìm thấy lịch hẹn thuộc bệnh nhân này.');
            }
            if (!in_array($appointment['trangthai'], ['cho_thanh_toan', 'cho_xac_nhan'], true)) {
                throw new RuntimeException('Lịch hẹn không còn hiệu lực để thanh toán.');
            }
            if (($appointment['thanh_toan'] ?? '') === 'da_thanh_toan') {
                throw new RuntimeException('Lịch hẹn đã được thanh toán thành công.');
            }
            if ($this->hasSuccessfulPayment($lichHenId)) {
                throw new RuntimeException('Lịch hẹn đã được thanh toán thành công.');
            }

            $existing = $this->findByLichHen($lichHenId, $userId);
            if ($existing && $existing['trang_thai'] === 'cho_xu_ly'
                && ($existing['moi_truong'] ?? '') === 'thu_nghiem') {
                $expireStatement = mysqli_prepare(
                    $this->db,
                    "UPDATE thanhtoan
                     SET trang_thai='het_han',ly_do_tu_choi='Giao dịch Sandbox đã hết hạn.'
                     WHERE id=? AND trang_thai='cho_xu_ly' AND moi_truong='thu_nghiem'
                       AND phuong_thuc='vnpay_sandbox'
                       AND (het_han_luc<=NOW()
                            OR (het_han_luc IS NULL AND created_at<=DATE_SUB(NOW(),INTERVAL 15 MINUTE)))"
                );
                if (!$expireStatement) {
                    throw new RuntimeException('Không thể kiểm tra thời hạn giao dịch Sandbox.');
                }
                $existingPaymentId = (int)$existing['id'];
                mysqli_stmt_bind_param($expireStatement, 'i', $existingPaymentId);
                if (!mysqli_stmt_execute($expireStatement)) {
                    mysqli_stmt_close($expireStatement);
                    throw new RuntimeException('Không thể kiểm tra thời hạn giao dịch Sandbox.');
                }
                mysqli_stmt_close($expireStatement);
                $existing = $this->findByLichHen($lichHenId, $userId);
            }
            if ($existing && $existing['trang_thai'] === 'cho_xu_ly') {
                if (($existing['moi_truong'] ?? 'thuc') === 'thu_nghiem'
                    || !$this->isLegacyUnsubmittedPaymentDraft($existing)) {
                    throw new RuntimeException('Lịch hẹn đã có giao dịch chờ xử lý, không thể tạo giao dịch VNPay trùng.');
                }

                $stmt = mysqli_prepare(
                    $this->db,
                    "UPDATE thanhtoan
                     SET so_tien=?,phuong_thuc='vnpay_sandbox',moi_truong='thu_nghiem',
                         ma_giao_dich=?,ma_giao_dich_ngan_hang=NULL,
                         ma_tham_chieu_cong_thanh_toan=?,vnp_create_date=?,
                         vnp_querydr_last_at=NULL,trang_thai='cho_xu_ly',
                         het_han_luc=DATE_ADD(NOW(),INTERVAL 15 MINUTE),ly_do_tu_choi=NULL
                     WHERE id=? AND id_benhnhan=? AND trang_thai='cho_xu_ly'
                       AND moi_truong='thuc'"
                );
                if (!$stmt) {
                    throw new RuntimeException('Không thể chuyển yêu cầu thanh toán sang VNPay Sandbox.');
                }
                $paymentId = (int)$existing['id'];
                mysqli_stmt_bind_param(
                    $stmt,
                    'dsssii',
                    $soTien,
                    $transactionReference,
                    $transactionReference,
                    $transactionDate,
                    $paymentId,
                    $userId
                );
                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException('Không thể chuyển yêu cầu thanh toán sang VNPay Sandbox.');
                }
                $updated = mysqli_stmt_affected_rows($stmt) === 1;
                mysqli_stmt_close($stmt);
                if (!$updated) {
                    throw new RuntimeException('Yêu cầu thanh toán đã thay đổi. Vui lòng tải lại trang.');
                }
                if (!mysqli_commit($this->db)) {
                    throw new RuntimeException('Không thể hoàn tất tạo giao dịch VNPay Sandbox.');
                }
                return $paymentId;
            }

            $stmt = mysqli_prepare(
                $this->db,
                "INSERT INTO thanhtoan
                 (id_lichhen,id_benhnhan,so_tien,phuong_thuc,moi_truong,ma_giao_dich,
                  ma_tham_chieu_cong_thanh_toan,vnp_create_date,trang_thai,het_han_luc)
                 VALUES (?,?,?,'vnpay_sandbox','thu_nghiem',?,?,?,'cho_xu_ly',
                         DATE_ADD(NOW(),INTERVAL 15 MINUTE))"
            );
            if (!$stmt) {
                throw new RuntimeException('Không thể tạo giao dịch VNPay Sandbox.');
            }
            mysqli_stmt_bind_param(
                $stmt,
                'iidsss',
                $lichHenId,
                $userId,
                $soTien,
                $transactionReference,
                $transactionReference,
                $transactionDate
            );
            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                throw new RuntimeException('Không thể tạo giao dịch VNPay Sandbox.');
            }
            $id = (int)mysqli_stmt_insert_id($stmt);
            mysqli_stmt_close($stmt);
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất tạo giao dịch VNPay Sandbox.');
            }
            return $id;
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    private function isLegacyUnsubmittedPaymentDraft(array $payment): bool
    {
        return ($payment['trang_thai'] ?? '') === 'cho_xu_ly'
            && ($payment['moi_truong'] ?? 'thuc') === 'thuc'
            && in_array(
                (string)($payment['phuong_thuc'] ?? ''),
                ['tien_mat', 'chuyen_khoan', 'gia_lap'],
                true
            )
            && empty($payment['ma_giao_dich'])
            && empty($payment['ma_giao_dich_ngan_hang'])
            && empty($payment['updated_at']);
    }

    public function claimSandboxQueryDr(string $transactionReference, int $cooldownSeconds = 8): ?array
    {
        $cooldownSeconds = max(5, min(60, $cooldownSeconds));
        $stmt = mysqli_prepare(
            $this->db,
            "UPDATE thanhtoan SET vnp_querydr_last_at=NOW()
             WHERE ma_giao_dich=? AND moi_truong='thu_nghiem'
               AND phuong_thuc='vnpay_sandbox' AND trang_thai IN ('cho_xu_ly','het_han')
               AND (vnp_querydr_last_at IS NULL
                    OR vnp_querydr_last_at<=DATE_SUB(NOW(),INTERVAL $cooldownSeconds SECOND))"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể chuẩn bị truy vấn trạng thái VNPay.');
        }
        mysqli_stmt_bind_param($stmt, 's', $transactionReference);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể kiểm tra trạng thái VNPay.');
        }
        $claimed = mysqli_stmt_affected_rows($stmt) === 1;
        mysqli_stmt_close($stmt);
        if (!$claimed) {
            return null;
        }

        return $this->findByTransactionReference($transactionReference);
    }

    public function create(int $lichHenId, int $userId, float $soTien, string $phuongThuc): int
    {
        $pt = $this->esc($phuongThuc);
        $this->execute(
            "INSERT INTO thanhtoan (id_lichhen,id_benhnhan,so_tien,phuong_thuc,trang_thai)
             VALUES ($lichHenId,$userId,$soTien,'$pt','cho_xu_ly')"
        );
        return $this->lastInsertId();
    }

    public function updateMaGiaoDich(int $id, string $maGiaoDich): void
    {
        $m = $this->esc($maGiaoDich);
        $this->execute(
            "UPDATE thanhtoan SET phuong_thuc='chuyen_khoan',ma_giao_dich='$m',
             trang_thai='cho_xu_ly' WHERE id=$id"
        );
    }

    public function createWithMaGiaoDich(int $lichHenId, int $userId, float $soTien, string $maGiaoDich): void
    {
        $m = $this->esc($maGiaoDich);
        $this->execute(
            "INSERT INTO thanhtoan (id_lichhen,id_benhnhan,so_tien,phuong_thuc,ma_giao_dich,trang_thai)
             VALUES ($lichHenId,$userId,$soTien,'chuyen_khoan','$m','cho_xu_ly')"
        );
    }

    /** Admin xác nhận thanh toán */
    public function confirm(int $paymentId, ?int $adminId = null, string $bankReference = ''): ?int
    {
        $p = $this->findById($paymentId);
        if (!$p || $p['trang_thai'] !== 'cho_xu_ly') return null;
        if (($p['moi_truong'] ?? 'thuc') === 'thu_nghiem') return null;

        $lichHenId = (int)$p['id_lichhen'];
        $bankReference = trim($bankReference);
        if ($bankReference === '') {
            throw new RuntimeException('Vui lòng nhập mã giao dịch ngân hàng thực tế.');
        }
        $bookingModel = new LichHenModel();
        $bookingModel->expireUnpaidAppointments(
            null,
            (int)$p['id_bacsi'],
            (string)$p['ngay_kham']
        );
        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu xác nhận thanh toán.');
        }

        try {
            $bookingModel->lockDoctorForScheduling((int)$p['id_bacsi']);
            $appointmentStatement = mysqli_prepare(
                $this->db,
                'SELECT id,id_benhnhan,ma_lichhen,trangthai FROM lichhen WHERE id=? FOR UPDATE'
            );
            if (!$appointmentStatement) {
                throw new RuntimeException('Không thể khóa lịch hẹn khi xác nhận thanh toán.');
            }
            mysqli_stmt_bind_param($appointmentStatement, 'i', $lichHenId);
            if (!mysqli_stmt_execute($appointmentStatement)) {
                mysqli_stmt_close($appointmentStatement);
                throw new RuntimeException('Không thể khóa lịch hẹn khi xác nhận thanh toán.');
            }
            $appointmentResult = mysqli_stmt_get_result($appointmentStatement);
            $appointment = $appointmentResult ? mysqli_fetch_assoc($appointmentResult) : null;
            mysqli_stmt_close($appointmentStatement);
            if (!$appointment) {
                mysqli_rollback($this->db);
                return null;
            }
            if (!in_array($appointment['trangthai'], ['cho_thanh_toan', 'cho_xac_nhan'], true)) {
                mysqli_rollback($this->db);
                return null;
            }

            $successfulStatement = mysqli_prepare(
                $this->db,
                "SELECT id FROM thanhtoan
                 WHERE id_lichhen=? AND trang_thai='thanh_cong' LIMIT 1"
            );
            if (!$successfulStatement) {
                throw new RuntimeException('Không thể kiểm tra thanh toán trùng.');
            }
            mysqli_stmt_bind_param($successfulStatement, 'i', $lichHenId);
            if (!mysqli_stmt_execute($successfulStatement)) {
                mysqli_stmt_close($successfulStatement);
                throw new RuntimeException('Không thể kiểm tra thanh toán trùng.');
            }
            $successfulResult = mysqli_stmt_get_result($successfulStatement);
            $alreadyPaid = $successfulResult ? mysqli_fetch_assoc($successfulResult) : null;
            mysqli_stmt_close($successfulStatement);
            if ($alreadyPaid !== null) {
                mysqli_rollback($this->db);
                return null;
            }

            if ($bookingModel->hasConfirmedConflictForUpdate(
                (int)$p['id_bacsi'],
                (string)$p['ngay_kham'],
                (string)$p['gio_kham'],
                $lichHenId
            )) {
                mysqli_rollback($this->db);
                throw new BookingConflictException('Khung giờ này đã có người đặt');
            }

            $updatePayment = mysqli_prepare(
                $this->db,
                "UPDATE thanhtoan SET trang_thai='thanh_cong',
                    ma_giao_dich_ngan_hang=?,
                    ma_giao_dich=CASE WHEN ma_giao_dich IS NULL OR ma_giao_dich='' THEN ? ELSE ma_giao_dich END,
                    xac_nhan_boi=?,xac_nhan_luc=NOW(),ly_do_tu_choi=NULL
                 WHERE id=? AND trang_thai='cho_xu_ly' AND moi_truong<>'thu_nghiem'"
            );
            if (!$updatePayment) {
                throw new RuntimeException('Không thể chuẩn bị cập nhật thanh toán.');
            }
            mysqli_stmt_bind_param($updatePayment, 'ssii', $bankReference, $bankReference, $adminId, $paymentId);
            if (!mysqli_stmt_execute($updatePayment)) {
                mysqli_stmt_close($updatePayment);
                throw new RuntimeException('Không thể cập nhật thanh toán.');
            }
            $updated = mysqli_stmt_affected_rows($updatePayment) === 1;
            mysqli_stmt_close($updatePayment);
            if (!$updated) {
                mysqli_rollback($this->db);
                return null;
            }

            $updateAppointment = mysqli_prepare(
                $this->db,
                "UPDATE lichhen SET thanh_toan='da_thanh_toan',trangthai='da_xac_nhan'
                 WHERE id=? AND trangthai IN ('cho_thanh_toan','cho_xac_nhan')"
            );
            if (!$updateAppointment) {
                throw new RuntimeException('Không thể chuẩn bị cập nhật lịch hẹn.');
            }
            mysqli_stmt_bind_param($updateAppointment, 'i', $lichHenId);
            if (!mysqli_stmt_execute($updateAppointment)) {
                mysqli_stmt_close($updateAppointment);
                throw new RuntimeException('Không thể cập nhật lịch hẹn.');
            }
            $appointmentUpdated = mysqli_stmt_affected_rows($updateAppointment) === 1;
            mysqli_stmt_close($updateAppointment);
            if (!$appointmentUpdated) {
                mysqli_rollback($this->db);
                return null;
            }
            (new NotificationModel())->create(
                (int)$appointment['id_benhnhan'],
                'Lịch hẹn đã được xác nhận',
                'Thanh toán cho lịch ' . $appointment['ma_lichhen'] . ' đã thành công. Lịch hẹn của bạn đã được xác nhận.',
                '/CN/lich-hen.php',
                'Xem lịch hẹn',
                'appointment-paid-' . $lichHenId
            );
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất xác nhận thanh toán.');
            }
            return $lichHenId;
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    public function confirmRefund(int $refundId, int $adminId, string $refundReference): bool
    {
        $refundReference = trim($refundReference);
        if ($refundReference === '' || strlen($refundReference) > 100) {
            throw new RuntimeException('Vui lòng nhập mã giao dịch hoàn tiền hợp lệ.');
        }
        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu xác nhận hoàn tiền.');
        }
        try {
            $statement = mysqli_prepare(
                $this->db,
                "SELECT r.id,r.id_lichhen,r.id_thanhtoan,r.so_tien,r.trang_thai,
                        t.id_benhnhan,l.ma_lichhen
                 FROM hoan_tien r
                 INNER JOIN thanhtoan t ON t.id=r.id_thanhtoan
                 INNER JOIN lichhen l ON l.id=r.id_lichhen
                 WHERE r.id=? FOR UPDATE"
            );
            if (!$statement) {
                throw new RuntimeException('Không thể khóa yêu cầu hoàn tiền.');
            }
            mysqli_stmt_bind_param($statement, 'i', $refundId);
            if (!mysqli_stmt_execute($statement)) {
                $error = mysqli_stmt_error($statement);
                mysqli_stmt_close($statement);
                throw new RuntimeException('Không thể tải yêu cầu hoàn tiền: ' . $error);
            }
            $result = mysqli_stmt_get_result($statement);
            $refund = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($statement);
            if (!$refund || $refund['trang_thai'] !== 'cho_xu_ly') {
                mysqli_rollback($this->db);
                return false;
            }

            $updateRefund = mysqli_prepare(
                $this->db,
                "UPDATE hoan_tien SET trang_thai='da_hoan_tien',
                        ma_giao_dich_hoan=?,xac_nhan_boi=?,xac_nhan_luc=NOW()
                 WHERE id=? AND trang_thai='cho_xu_ly'"
            );
            if (!$updateRefund) {
                throw new RuntimeException('Không thể chuẩn bị xác nhận hoàn tiền.');
            }
            mysqli_stmt_bind_param($updateRefund, 'sii', $refundReference, $adminId, $refundId);
            if (!mysqli_stmt_execute($updateRefund)) {
                $error = mysqli_stmt_error($updateRefund);
                mysqli_stmt_close($updateRefund);
                throw new RuntimeException('Không thể xác nhận hoàn tiền: ' . $error);
            }
            $updated = mysqli_stmt_affected_rows($updateRefund) === 1;
            mysqli_stmt_close($updateRefund);
            if (!$updated) {
                mysqli_rollback($this->db);
                return false;
            }

            $paymentId = (int)$refund['id_thanhtoan'];
            $appointmentId = (int)$refund['id_lichhen'];
            $updatePayment = mysqli_prepare(
                $this->db,
                "UPDATE thanhtoan SET trang_thai='hoan_tien'
                 WHERE id=? AND trang_thai='cho_hoan_tien'"
            );
            if (!$updatePayment) {
                throw new RuntimeException('Không thể cập nhật giao dịch hoàn tiền.');
            }
            mysqli_stmt_bind_param($updatePayment, 'i', $paymentId);
            if (!mysqli_stmt_execute($updatePayment) || mysqli_stmt_affected_rows($updatePayment) !== 1) {
                $error = mysqli_stmt_error($updatePayment);
                mysqli_stmt_close($updatePayment);
                throw new RuntimeException('Giao dịch thanh toán không còn chờ hoàn tiền: ' . $error);
            }
            mysqli_stmt_close($updatePayment);

            $updateAppointment = mysqli_prepare(
                $this->db,
                "UPDATE lichhen SET thanh_toan='hoan_tien' WHERE id=? AND trangthai='da_huy'"
            );
            if (!$updateAppointment) {
                throw new RuntimeException('Không thể cập nhật trạng thái lịch hẹn.');
            }
            mysqli_stmt_bind_param($updateAppointment, 'i', $appointmentId);
            if (!mysqli_stmt_execute($updateAppointment)) {
                $error = mysqli_stmt_error($updateAppointment);
                mysqli_stmt_close($updateAppointment);
                throw new RuntimeException('Không thể cập nhật trạng thái lịch hẹn: ' . $error);
            }
            mysqli_stmt_close($updateAppointment);
            (new NotificationModel())->create(
                (int)$refund['id_benhnhan'],
                'Đã hoàn tiền',
                'Khoản hoàn tiền ' . number_format((float)$refund['so_tien'], 0, ',', '.') . ' đ cho lịch '
                    . $refund['ma_lichhen'] . ' đã được chuyển. Mã giao dịch hoàn: ' . $refundReference . '.',
                '/CN/lich-hen.php',
                'Xem lịch hẹn',
                'refund-completed-' . $refundId
            );
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất xác nhận hoàn tiền.');
            }
            return true;
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    public function confirmSandbox(string $transactionReference, int $amountInVnp): ?int
    {
        $p = $this->findByTransactionReference($transactionReference);
        if (!$p || ($p['moi_truong'] ?? '') !== 'thu_nghiem'
            || ($p['phuong_thuc'] ?? '') !== 'vnpay_sandbox') {
            return null;
        }
        $paymentId = (int)$p['id'];
        $lichHenId = (int)$p['id_lichhen'];
        $bookingModel = new LichHenModel();
        $bookingModel->expireUnpaidAppointments(
            null,
            (int)$p['id_bacsi'],
            (string)$p['ngay_kham']
        );

        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu xác nhận thanh toán Sandbox.');
        }
        try {
            $bookingModel->lockDoctorForScheduling((int)$p['id_bacsi']);
            $appointmentStatement = mysqli_prepare(
                $this->db,
                "SELECT id,id_benhnhan,ma_lichhen,trangthai FROM lichhen WHERE id=? FOR UPDATE"
            );
            if (!$appointmentStatement) {
                throw new RuntimeException('Không thể khóa lịch hẹn khi xác nhận Sandbox.');
            }
            mysqli_stmt_bind_param($appointmentStatement, 'i', $lichHenId);
            if (!mysqli_stmt_execute($appointmentStatement)) {
                mysqli_stmt_close($appointmentStatement);
                throw new RuntimeException('Không thể khóa lịch hẹn khi xác nhận Sandbox.');
            }
            $appointmentResult = mysqli_stmt_get_result($appointmentStatement);
            $appointment = $appointmentResult ? mysqli_fetch_assoc($appointmentResult) : null;
            mysqli_stmt_close($appointmentStatement);
            if (!$appointment) {
                mysqli_rollback($this->db);
                return null;
            }
            if (!in_array($appointment['trangthai'], ['cho_thanh_toan', 'cho_xac_nhan', 'da_xac_nhan'], true)) {
                mysqli_rollback($this->db);
                return null;
            }

            $paymentStatement = mysqli_prepare(
                $this->db,
                "SELECT id_lichhen,so_tien,trang_thai,moi_truong,phuong_thuc,
                        ma_giao_dich,ma_tham_chieu_cong_thanh_toan
                 FROM thanhtoan WHERE id=? FOR UPDATE"
            );
            if (!$paymentStatement) {
                throw new RuntimeException('Không thể khóa giao dịch VNPay.');
            }
            mysqli_stmt_bind_param($paymentStatement, 'i', $paymentId);
            if (!mysqli_stmt_execute($paymentStatement)) {
                mysqli_stmt_close($paymentStatement);
                throw new RuntimeException('Không thể khóa giao dịch VNPay.');
            }
            $paymentResult = mysqli_stmt_get_result($paymentStatement);
            $lockedPayment = $paymentResult ? mysqli_fetch_assoc($paymentResult) : null;
            mysqli_stmt_close($paymentStatement);
            if (!$lockedPayment
                || (int)$lockedPayment['id_lichhen'] !== $lichHenId
                || ($lockedPayment['moi_truong'] ?? '') !== 'thu_nghiem'
                || ($lockedPayment['phuong_thuc'] ?? '') !== 'vnpay_sandbox'
                || !hash_equals((string)$lockedPayment['ma_giao_dich'], $transactionReference)
                || !hash_equals(
                    (string)$lockedPayment['ma_tham_chieu_cong_thanh_toan'],
                    $transactionReference
                )
                || (int)round((float)$lockedPayment['so_tien'] * 100) !== $amountInVnp) {
                mysqli_rollback($this->db);
                return null;
            }
            if (($lockedPayment['trang_thai'] ?? '') === 'thanh_cong') {
                $syncAppointment = mysqli_prepare(
                    $this->db,
                    "UPDATE lichhen SET thanh_toan='da_thanh_toan',trangthai='da_xac_nhan'
                     WHERE id=? AND trangthai IN ('cho_thanh_toan','cho_xac_nhan')"
                );
                if (!$syncAppointment) {
                    throw new RuntimeException('Không thể đồng bộ trạng thái lịch hẹn.');
                }
                mysqli_stmt_bind_param($syncAppointment, 'i', $lichHenId);
                if (!mysqli_stmt_execute($syncAppointment)) {
                    $error = mysqli_stmt_error($syncAppointment);
                    mysqli_stmt_close($syncAppointment);
                    throw new RuntimeException('Không thể đồng bộ trạng thái lịch hẹn: ' . $error);
                }
                mysqli_stmt_close($syncAppointment);
                if (!mysqli_commit($this->db)) {
                    throw new RuntimeException('Không thể hoàn tất xác nhận Sandbox.');
                }
                return $lichHenId;
            }
            if (!in_array(($lockedPayment['trang_thai'] ?? ''), ['cho_xu_ly', 'het_han'], true)) {
                mysqli_rollback($this->db);
                return null;
            }

            if ($bookingModel->hasConfirmedConflictForUpdate(
                (int)$p['id_bacsi'],
                (string)$p['ngay_kham'],
                (string)$p['gio_kham'],
                $lichHenId
            )) {
                mysqli_rollback($this->db);
                throw new BookingConflictException('Khung giờ này đã có người đặt');
            }

            $successfulStatement = mysqli_prepare(
                $this->db,
                "SELECT id FROM thanhtoan
                 WHERE id_lichhen=? AND trang_thai='thanh_cong' LIMIT 1"
            );
            if (!$successfulStatement) {
                throw new RuntimeException('Không thể kiểm tra thanh toán trùng.');
            }
            mysqli_stmt_bind_param($successfulStatement, 'i', $lichHenId);
            if (!mysqli_stmt_execute($successfulStatement)) {
                mysqli_stmt_close($successfulStatement);
                throw new RuntimeException('Không thể kiểm tra thanh toán trùng.');
            }
            $successfulResult = mysqli_stmt_get_result($successfulStatement);
            $alreadyPaid = $successfulResult ? mysqli_fetch_assoc($successfulResult) : null;
            mysqli_stmt_close($successfulStatement);
            if ($alreadyPaid !== null) {
                mysqli_rollback($this->db);
                return null;
            }

            $updatePayment = mysqli_prepare(
                $this->db,
                "UPDATE thanhtoan SET trang_thai='thanh_cong',
                    xac_nhan_luc=NOW(),ly_do_tu_choi=NULL
                 WHERE id=? AND ma_giao_dich=?
                   AND ma_tham_chieu_cong_thanh_toan=?
                   AND trang_thai IN ('cho_xu_ly','het_han')
                   AND moi_truong='thu_nghiem' AND phuong_thuc='vnpay_sandbox'"
            );
            if (!$updatePayment) {
                throw new RuntimeException('Không thể cập nhật giao dịch VNPay.');
            }
            mysqli_stmt_bind_param(
                $updatePayment,
                'iss',
                $paymentId,
                $transactionReference,
                $transactionReference
            );
            if (!mysqli_stmt_execute($updatePayment)) {
                mysqli_stmt_close($updatePayment);
                throw new RuntimeException('Không thể cập nhật giao dịch VNPay.');
            }
            $updated = mysqli_stmt_affected_rows($updatePayment) === 1;
            mysqli_stmt_close($updatePayment);
            if (!$updated) {
                mysqli_rollback($this->db);
                return null;
            }

            $updateAppointment = mysqli_prepare(
                $this->db,
                "UPDATE lichhen SET thanh_toan='da_thanh_toan',trangthai='da_xac_nhan'
                 WHERE id=? AND trangthai IN ('cho_thanh_toan','cho_xac_nhan')"
            );
            if (!$updateAppointment) {
                throw new RuntimeException('Không thể cập nhật trạng thái lịch hẹn.');
            }
            mysqli_stmt_bind_param($updateAppointment, 'i', $lichHenId);
            if (!mysqli_stmt_execute($updateAppointment)) {
                mysqli_stmt_close($updateAppointment);
                throw new RuntimeException('Không thể cập nhật trạng thái lịch hẹn.');
            }
            $appointmentUpdated = mysqli_stmt_affected_rows($updateAppointment) === 1;
            mysqli_stmt_close($updateAppointment);
            if (!$appointmentUpdated) {
                mysqli_rollback($this->db);
                return null;
            }
            (new NotificationModel())->create(
                (int)$appointment['id_benhnhan'],
                'Lịch hẹn đã được xác nhận',
                'Thanh toán cho lịch ' . $appointment['ma_lichhen'] . ' đã thành công. Lịch hẹn của bạn đã được xác nhận.',
                '/CN/lich-hen.php',
                'Xem lịch hẹn',
                'appointment-paid-' . $lichHenId
            );
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất xác nhận Sandbox.');
            }
            return $lichHenId;
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }

    public function expireSandboxPendingForAppointment(int $appointmentId, int $patientId): int
    {
        $stmt = mysqli_prepare(
            $this->db,
            "UPDATE thanhtoan
             SET trang_thai='het_han',ly_do_tu_choi='Giao dịch Sandbox đã hết hạn.'
             WHERE id_lichhen=? AND id_benhnhan=? AND moi_truong='thu_nghiem'
               AND phuong_thuc='vnpay_sandbox' AND trang_thai='cho_xu_ly'
               AND (het_han_luc<=NOW()
                    OR (het_han_luc IS NULL AND created_at<=DATE_SUB(NOW(),INTERVAL 15 MINUTE)))"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể kiểm tra thời hạn thanh toán Sandbox.');
        }
        mysqli_stmt_bind_param($stmt, 'ii', $appointmentId, $patientId);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể kiểm tra thời hạn thanh toán Sandbox.');
        }
        $expiredCount = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return max(0, $expiredCount);
    }

    public function expireSandboxPendingTransactions(): int
    {
        $stmt = mysqli_prepare(
            $this->db,
            "UPDATE thanhtoan
             SET trang_thai='het_han',ly_do_tu_choi='Giao dịch Sandbox đã hết hạn.'
             WHERE moi_truong='thu_nghiem' AND phuong_thuc='vnpay_sandbox'
               AND trang_thai='cho_xu_ly'
               AND (het_han_luc<=NOW()
                    OR (het_han_luc IS NULL AND created_at<=DATE_SUB(NOW(),INTERVAL 15 MINUTE)))"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể kiểm tra thời hạn thanh toán Sandbox.');
        }
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể kiểm tra thời hạn thanh toán Sandbox.');
        }
        $expiredCount = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return max(0, $expiredCount);
    }

    public function expireSandboxPendingByReference(string $transactionReference): bool
    {
        $stmt = mysqli_prepare(
            $this->db,
            "UPDATE thanhtoan
             SET trang_thai='het_han',ly_do_tu_choi='Giao dịch Sandbox đã hết hạn.'
             WHERE (ma_giao_dich=? OR ma_tham_chieu_cong_thanh_toan=?)
               AND moi_truong='thu_nghiem' AND phuong_thuc='vnpay_sandbox'
               AND trang_thai='cho_xu_ly'
               AND (het_han_luc<=NOW()
                    OR (het_han_luc IS NULL AND created_at<=DATE_SUB(NOW(),INTERVAL 15 MINUTE)))"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể kiểm tra thời hạn thanh toán Sandbox.');
        }
        mysqli_stmt_bind_param($stmt, 'ss', $transactionReference, $transactionReference);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể kiểm tra thời hạn thanh toán Sandbox.');
        }
        $expired = mysqli_stmt_affected_rows($stmt) === 1;
        mysqli_stmt_close($stmt);
        return $expired;
    }

    public function markSandboxFailed(string $transactionReference, string $reason): bool
    {
        $stmt = mysqli_prepare(
            $this->db,
            "UPDATE thanhtoan SET trang_thai='that_bai',ly_do_tu_choi=?,xac_nhan_luc=NOW()
             WHERE ma_giao_dich=? AND trang_thai='cho_xu_ly' AND moi_truong='thu_nghiem'"
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể cập nhật giao dịch VNPay.');
        }
        mysqli_stmt_bind_param($stmt, 'ss', $reason, $transactionReference);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Không thể cập nhật giao dịch VNPay.');
        }
        $updated = mysqli_stmt_affected_rows($stmt) === 1;
        mysqli_stmt_close($stmt);
        return $updated;
    }

    /** Admin từ chối */
    public function reject(int $paymentId, ?int $adminId = null, string $reason = ''): bool
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Vui lòng nhập lý do từ chối.');
        }
        $statement = mysqli_prepare(
            $this->db,
            "UPDATE thanhtoan SET trang_thai='that_bai',
             ly_do_tu_choi=?,xac_nhan_boi=?,xac_nhan_luc=NOW()
             WHERE id=? AND trang_thai='cho_xu_ly'"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể chuẩn bị từ chối giao dịch.');
        }
        mysqli_stmt_bind_param($statement, 'sii', $reason, $adminId, $paymentId);
        if (!mysqli_stmt_execute($statement)) {
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể từ chối giao dịch.');
        }
        $updated = mysqli_stmt_affected_rows($statement) === 1;
        mysqli_stmt_close($statement);
        return $updated;
    }

    /** Danh sách chờ xác nhận */
    public function getPending(): array
    {
        return $this->fetchAll(
            "SELECT t.*, l.ma_lichhen, l.ngay_kham, l.gio_kham, l.loai_kham,
                    u_bn.fullname AS ten_benhnhan, u_bn.phone AS phone_benhnhan,
                    u_bs.fullname AS ten_bacsi
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             WHERE t.trang_thai='cho_xu_ly'
               AND NOT " . self::LEGACY_BOOKING_DRAFT . "
             ORDER BY t.created_at ASC"
        );
    }

    public function countPending(): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM thanhtoan t
             WHERE t.trang_thai='cho_xu_ly'
               AND NOT " . self::LEGACY_BOOKING_DRAFT
        );
        return (int)($row['total'] ?? 0);
    }

    public function getPendingPage(int $limit, int $offset): array
    {
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        return $this->fetchAll(
            "SELECT t.*, l.ma_lichhen, l.ngay_kham, l.gio_kham, l.loai_kham,
                    u_bn.fullname AS ten_benhnhan, u_bn.phone AS phone_benhnhan,
                    u_bs.fullname AS ten_bacsi
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             WHERE t.trang_thai='cho_xu_ly'
               AND NOT " . self::LEGACY_BOOKING_DRAFT . "
             ORDER BY t.created_at ASC
             LIMIT $limit OFFSET $offset"
        );
    }

    /** Thống kê tháng */
    public function getMonthStats(int $thang, int $nam): array
    {
        [$start, $end] = $this->monthRange($thang, $nam);
        $stats = $this->preparedOne(
            "SELECT COALESCE(SUM(CASE WHEN t.trang_thai IN ('thanh_cong','cho_hoan_tien','hoan_tien')
                                     THEN t.so_tien ELSE 0 END),0) AS dt,
                    COUNT(*) AS so_gd,
                    SUM(CASE WHEN t.trang_thai='cho_xu_ly' THEN 1 ELSE 0 END) AS cho_xn,
                    SUM(CASE WHEN t.trang_thai='thanh_cong' THEN 1 ELSE 0 END) AS da_xn
             FROM thanhtoan t
             WHERE t.created_at>=? AND t.created_at<? AND NOT " . self::LEGACY_BOOKING_DRAFT,
            'ss',
            [$start, $end]
        ) ?? ['dt'=>0,'so_gd'=>0,'cho_xn'=>0,'da_xn'=>0];
        $refund = $this->preparedOne(
            'SELECT COALESCE(SUM(so_tien),0) AS total FROM hoan_tien WHERE created_at>=? AND created_at<?',
            'ss',
            [$start, $end]
        );
        $stats['dt'] = (float)$stats['dt'] - (float)($refund['total'] ?? 0);
        return $stats;
    }

    /** Lịch sử giao dịch trong tháng */
    public function getHistory(int $thang, int $nam, string $sort = 'newest'): array
    {
        return $this->fetchAll(
            "SELECT t.*, l.ma_lichhen, l.ngay_kham, l.loai_kham,
                    u_bn.fullname AS ten_benhnhan,
                    u_bs.fullname AS ten_bacsi
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             WHERE MONTH(t.created_at)=$thang AND YEAR(t.created_at)=$nam
               AND NOT " . self::LEGACY_BOOKING_DRAFT . "
             ORDER BY " . LichHenModel::appointmentOrderBy($sort)
        );
    }

    public function countHistory(int $thang, int $nam): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM thanhtoan t
             WHERE MONTH(t.created_at)=$thang AND YEAR(t.created_at)=$nam
               AND NOT " . self::LEGACY_BOOKING_DRAFT
        );
        return (int)($row['total'] ?? 0);
    }

    public function getHistoryPage(
        int $thang,
        int $nam,
        int $limit,
        int $offset,
        string $sort = 'newest'
    ): array
    {
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        return $this->fetchAll(
            "SELECT t.*, l.ma_lichhen, l.ngay_kham, l.loai_kham,
                    u_bn.fullname AS ten_benhnhan,
                    u_bs.fullname AS ten_bacsi
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             WHERE MONTH(t.created_at)=$thang AND YEAR(t.created_at)=$nam
               AND NOT " . self::LEGACY_BOOKING_DRAFT . "
             ORDER BY " . LichHenModel::appointmentOrderBy($sort) . "
             LIMIT $limit OFFSET $offset"
        );
    }

    public function countHistoryFiltered(
        int $thang,
        int $nam,
        string $search = '',
        string $status = 'all',
        string $method = 'all'
    ): int {
        [$where, $types, $params] = $this->paymentFilters(
            $thang,
            $nam,
            $search,
            $status,
            $method
        );
        $row = $this->preparedOne(
            "SELECT COUNT(*) AS total
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             WHERE $where",
            $types,
            $params
        );
        return (int)($row['total'] ?? 0);
    }

    public function getHistoryPageFiltered(
        int $thang,
        int $nam,
        int $limit,
        int $offset,
        string $search = '',
        string $status = 'all',
        string $method = 'all',
        string $sort = 'newest'
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        [$where, $types, $params] = $this->paymentFilters(
            $thang,
            $nam,
            $search,
            $status,
            $method
        );
        return $this->preparedAll(
            "SELECT t.*, l.ma_lichhen, l.ngay_kham, l.gio_kham, l.loai_kham,
                    u_bn.fullname AS ten_benhnhan,
                    u_bs.fullname AS ten_bacsi,
                    r.id AS refund_id,r.trang_thai AS refund_status,
                    r.so_tien AS refund_amount,r.ma_giao_dich_hoan
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             LEFT JOIN hoan_tien r ON r.id_thanhtoan=t.id
             WHERE $where
             ORDER BY " . LichHenModel::appointmentOrderBy($sort) . "
             LIMIT ? OFFSET ?",
            $types . 'ii',
            array_merge($params, [$limit, $offset])
        );
    }

    public function countPendingFiltered(
        int $thang,
        int $nam,
        string $search = '',
        string $method = 'all'
    ): int {
        [$where, $types, $params] = $this->paymentFilters($thang, $nam, $search, 'cho_xu_ly', $method);
        $row = $this->preparedOne(
            "SELECT COUNT(*) AS total
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             WHERE $where",
            $types,
            $params
        );
        return (int)($row['total'] ?? 0);
    }

    public function getPendingFilteredPage(
        int $thang,
        int $nam,
        int $limit,
        int $offset,
        string $search = '',
        string $method = 'all',
        string $sort = 'newest'
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        [$where, $types, $params] = $this->paymentFilters($thang, $nam, $search, 'cho_xu_ly', $method);
        return $this->preparedAll(
            "SELECT t.*, l.ma_lichhen, l.ngay_kham, l.gio_kham, l.loai_kham,
                    u_bn.fullname AS ten_benhnhan, u_bn.phone AS phone_benhnhan,
                    u_bs.fullname AS ten_bacsi
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             WHERE $where
             ORDER BY " . LichHenModel::appointmentOrderBy($sort) . "
             LIMIT ? OFFSET ?",
            $types . 'ii',
            array_merge($params, [$limit, $offset])
        );
    }

    public function countPendingTransferPayments(): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM thanhtoan t
             WHERE t.trang_thai='cho_xu_ly'
               AND t.phuong_thuc IN ('chuyen_khoan','qr_ngan_hang')
               AND NOT " . self::LEGACY_BOOKING_DRAFT
        );
        return (int)($row['total'] ?? 0);
    }

    /** Doanh thu tháng để hiển thị ở admin dashboard */
    public function getMonthRevenue(int $thang, int $nam): float
    {
        [$start, $end] = $this->monthRange($thang, $nam);
        $row = $this->preparedOne(
            "SELECT COALESCE(SUM(so_tien),0) AS t FROM thanhtoan
             WHERE trang_thai IN ('thanh_cong','cho_hoan_tien','hoan_tien')
               AND created_at>=? AND created_at<?",
            'ss',
            [$start, $end]
        );
        $refund = $this->preparedOne(
            'SELECT COALESCE(SUM(so_tien),0) AS t FROM hoan_tien WHERE created_at>=? AND created_at<?',
            'ss',
            [$start, $end]
        );
        return (float)($row['t'] ?? 0) - (float)($refund['t'] ?? 0);
    }

    public function getPaymentDashboardStats(int $thang, int $nam): array
    {
        [$start, $end] = $this->monthRange($thang, $nam);
        $row = $this->preparedOne(
            "SELECT
                COUNT(*) AS tong,
                SUM(CASE WHEN t.trang_thai='cho_xu_ly' THEN 1 ELSE 0 END) AS cho_xac_nhan,
                SUM(CASE WHEN t.trang_thai='thanh_cong' THEN 1 ELSE 0 END) AS thanh_cong,
                SUM(CASE WHEN t.trang_thai='that_bai' THEN 1 ELSE 0 END) AS that_bai,
                SUM(CASE WHEN t.trang_thai='het_han' THEN 1 ELSE 0 END) AS het_han,
                SUM(CASE WHEN t.trang_thai='cho_hoan_tien' THEN 1 ELSE 0 END) AS cho_hoan_tien
             FROM thanhtoan t
             WHERE t.created_at>=? AND t.created_at<?
               AND NOT " . self::LEGACY_BOOKING_DRAFT
            ,
            'ss',
            [$start, $end]
        );
        $refundStats = $this->preparedOne(
            "SELECT COALESCE(SUM(CASE WHEN trang_thai='da_hoan_tien' THEN 1 ELSE 0 END),0) AS hoan_tien,
                    COALESCE(SUM(so_tien),0) AS refund_amount,
                    COALESCE(SUM(CASE WHEN trang_thai='cho_xu_ly' THEN 1 ELSE 0 END),0) AS cho_hoan_tien
             FROM hoan_tien WHERE created_at>=? AND created_at<?",
            'ss',
            [$start, $end]
        ) ?? [];
        return array_merge([
            'tong'=>0,'cho_xac_nhan'=>0,'thanh_cong'=>0,'that_bai'=>0,'het_han'=>0,
            'cho_hoan_tien'=>0
        ], $row ?: [], $refundStats);
    }

    /** Dữ liệu biểu đồ theo ngày */
    public function getDailyData(int $thang, int $nam): array
    {
        [$start, $end] = $this->monthRange($thang, $nam);
        $rows = $this->preparedAll(
            "SELECT DAY(created_at) AS d,SUM(so_tien) AS amount,
                    SUM(CASE WHEN trang_thai='thanh_cong' THEN 1 ELSE 0 END) AS count
             FROM thanhtoan
             WHERE trang_thai IN ('thanh_cong','cho_hoan_tien','hoan_tien')
               AND created_at>=? AND created_at<?
             GROUP BY DAY(created_at)
             ORDER BY DAY(created_at)",
            'ss',
            [$start, $end]
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['d']] = [
                'amount' => (float)$row['amount'],
                'count' => (int)$row['count'],
                'refund_amount' => 0.0,
            ];
        }
        $refundRows = $this->preparedAll(
            "SELECT DAY(created_at) AS d,SUM(so_tien) AS amount
             FROM hoan_tien WHERE created_at>=? AND created_at<?
             GROUP BY DAY(created_at) ORDER BY DAY(created_at)",
            'ss',
            [$start, $end]
        );
        foreach ($refundRows as $row) {
            $day = (int)$row['d'];
            if (!isset($map[$day])) {
                $map[$day] = ['amount' => 0.0, 'count' => 0, 'refund_amount' => 0.0];
            }
            $refundAmount = (float)$row['amount'];
            $map[$day]['amount'] -= $refundAmount;
            $map[$day]['refund_amount'] = $refundAmount;
        }
        return $map;
    }

    public function getRevenueSummary(int $thang, int $nam): array
    {
        [$start, $end] = $this->monthRange($thang, $nam);
        $summary = $this->preparedOne(
            "SELECT COALESCE(SUM(so_tien),0) AS gross_revenue,
                    SUM(CASE WHEN trang_thai='thanh_cong' THEN 1 ELSE 0 END) AS transactions,
                    COALESCE(
                        SUM(CASE WHEN trang_thai='thanh_cong' THEN so_tien ELSE 0 END)
                        / NULLIF(SUM(CASE WHEN trang_thai='thanh_cong' THEN 1 ELSE 0 END),0),
                        0
                    ) AS average_amount
             FROM thanhtoan
             WHERE trang_thai IN ('thanh_cong','cho_hoan_tien','hoan_tien')
               AND created_at>=? AND created_at<?",
            'ss',
            [$start, $end]
        ) ?? ['gross_revenue' => 0, 'transactions' => 0, 'average_amount' => 0];
        $refund = $this->preparedOne(
            'SELECT COALESCE(SUM(so_tien),0) AS refunded FROM hoan_tien WHERE created_at>=? AND created_at<?',
            'ss',
            [$start, $end]
        );
        $summary['refunded'] = (float)($refund['refunded'] ?? 0);
        $summary['revenue'] = (float)$summary['gross_revenue'] - $summary['refunded'];
        return $summary;
    }

    public function getRevenueBySpecialty(int $thang, int $nam): array
    {
        [$start, $end] = $this->monthRange($thang, $nam);
        $earnedRows = $this->preparedAll(
            "SELECT COALESCE(ck.ten,'Chưa phân chuyên khoa') AS specialty,
                    SUM(t.so_tien) AS revenue,
                    SUM(CASE WHEN t.trang_thai='thanh_cong' THEN 1 ELSE 0 END) AS transactions
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE t.trang_thai IN ('thanh_cong','cho_hoan_tien','hoan_tien')
               AND t.created_at>=? AND t.created_at<?
             GROUP BY ck.id,ck.ten
             ORDER BY revenue DESC, specialty ASC",
            'ss',
            [$start, $end]
        );
        $refundRows = $this->preparedAll(
            "SELECT COALESCE(ck.ten,'Chưa phân chuyên khoa') AS specialty,
                    SUM(r.so_tien) AS refunded
             FROM hoan_tien r
             INNER JOIN thanhtoan t ON r.id_thanhtoan=t.id
             LEFT JOIN lichhen l ON r.id_lichhen=l.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE r.created_at>=? AND r.created_at<?
             GROUP BY ck.id,ck.ten",
            'ss',
            [$start, $end]
        );
        $bySpecialty = [];
        foreach ($earnedRows as $row) {
            $bySpecialty[$row['specialty']] = [
                'specialty' => $row['specialty'],
                'revenue' => (float)$row['revenue'],
                'transactions' => (int)$row['transactions'],
            ];
        }
        foreach ($refundRows as $row) {
            $specialty = $row['specialty'];
            if (!isset($bySpecialty[$specialty])) {
                $bySpecialty[$specialty] = [
                    'specialty' => $specialty,
                    'revenue' => 0.0,
                    'transactions' => 0,
                ];
            }
            $bySpecialty[$specialty]['revenue'] -= (float)$row['refunded'];
        }
        $bySpecialty = array_values($bySpecialty);
        usort($bySpecialty, static function (array $left, array $right): int {
            return $right['revenue'] <=> $left['revenue']
                ?: strcmp($left['specialty'], $right['specialty']);
        });
        return $bySpecialty;
    }

    public function getTopDoctorRevenue(int $thang, int $nam, int $limit = 5): array
    {
        [$start, $end] = $this->monthRange($thang, $nam);
        $limit = max(1, min(5, $limit));
        $earnedRows = $this->preparedAll(
            "SELECT b.id AS doctor_id,COALESCE(u.fullname,'Bác sĩ') AS doctor_name,
                    COALESCE(ck.ten,'Chưa phân chuyên khoa') AS specialty,
                    SUM(t.so_tien) AS revenue,
                    SUM(CASE WHEN t.trang_thai='thanh_cong' THEN 1 ELSE 0 END) AS transactions
             FROM thanhtoan t
             INNER JOIN lichhen l ON t.id_lichhen=l.id
             INNER JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u ON b.user_id=u.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE t.trang_thai IN ('thanh_cong','cho_hoan_tien','hoan_tien')
               AND t.created_at>=? AND t.created_at<?
             GROUP BY b.id,u.fullname,ck.ten
             ORDER BY revenue DESC,doctor_name ASC",
            'ss',
            [$start, $end]
        );
        $refundRows = $this->preparedAll(
            "SELECT b.id AS doctor_id,COALESCE(u.fullname,'Bác sĩ') AS doctor_name,
                    COALESCE(ck.ten,'Chưa phân chuyên khoa') AS specialty,
                    COALESCE(SUM(r.so_tien),0) AS refunded
             FROM hoan_tien r
             INNER JOIN lichhen l ON r.id_lichhen=l.id
             INNER JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u ON b.user_id=u.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE r.created_at>=? AND r.created_at<?
             GROUP BY b.id,u.fullname,ck.ten",
            'ss',
            [$start, $end]
        );
        $doctors = [];
        foreach ($earnedRows as $row) {
            $doctorId = (int)$row['doctor_id'];
            $doctors[$doctorId] = [
                'doctor_id' => $doctorId,
                'doctor_name' => $row['doctor_name'],
                'specialty' => $row['specialty'],
                'revenue' => (float)$row['revenue'],
                'transactions' => (int)$row['transactions'],
            ];
        }
        foreach ($refundRows as $row) {
            $doctorId = (int)$row['doctor_id'];
            if (!isset($doctors[$doctorId])) {
                $doctors[$doctorId] = [
                    'doctor_id' => $doctorId,
                    'doctor_name' => $row['doctor_name'],
                    'specialty' => $row['specialty'],
                    'revenue' => 0.0,
                    'transactions' => 0,
                ];
            }
            $doctors[$doctorId]['revenue'] -= (float)$row['refunded'];
        }
        $doctors = array_values($doctors);
        usort($doctors, static function (array $left, array $right): int {
            return $right['revenue'] <=> $left['revenue']
                ?: strcmp($left['doctor_name'], $right['doctor_name']);
        });
        return array_slice($doctors, 0, $limit);
    }

    public function getSuccessfulRevenueRows(int $thang, int $nam): array
    {
        [$start, $end] = $this->monthRange($thang, $nam);
        return $this->preparedAll(
            "SELECT l.ma_lichhen,u_bn.fullname AS patient_name,
                    u_bs.fullname AS doctor_name,COALESCE(ck.ten,'') AS specialty,
                    t.created_at,t.so_tien,t.phuong_thuc,
                    COALESCE(NULLIF(t.ma_giao_dich_ngan_hang,''),
                             NULLIF(t.ma_giao_dich,''),
                             NULLIF(t.ma_tham_chieu_cong_thanh_toan,''),'') AS transaction_reference
             FROM thanhtoan t
             LEFT JOIN lichhen l ON t.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE t.trang_thai IN ('thanh_cong','cho_hoan_tien','hoan_tien')
               AND t.created_at>=? AND t.created_at<?
             UNION ALL
             SELECT l.ma_lichhen,u_bn.fullname AS patient_name,
                    u_bs.fullname AS doctor_name,COALESCE(ck.ten,'') AS specialty,
                    r.created_at,-r.so_tien AS so_tien,'Hoàn tiền' AS phuong_thuc,
                    COALESCE(r.ma_giao_dich_hoan,'') AS transaction_reference
             FROM hoan_tien r
             INNER JOIN thanhtoan t ON r.id_thanhtoan=t.id
             LEFT JOIN lichhen l ON r.id_lichhen=l.id
             LEFT JOIN users u_bn ON t.id_benhnhan=u_bn.id
             LEFT JOIN bacsi b ON l.id_bacsi=b.id
             LEFT JOIN users u_bs ON b.user_id=u_bs.id
             LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id
             WHERE r.created_at>=? AND r.created_at<?
             ORDER BY created_at DESC",
            'ssss',
            [$start, $end, $start, $end]
        );
    }

    private function paymentFilters(
        int $thang,
        int $nam,
        string $search,
        string $status,
        string $method
    ): array {
        [$start, $end] = $this->monthRange($thang, $nam);
        $conditions = [
            't.created_at>=?',
            't.created_at<?',
            'NOT ' . self::LEGACY_BOOKING_DRAFT,
        ];
        $types = 'ss';
        $params = [$start, $end];

        $search = trim($search);
        if ($search !== '') {
            $conditions[] = "(l.ma_lichhen LIKE ? OR u_bn.fullname LIKE ?
                             OR t.ma_giao_dich LIKE ? OR t.ma_giao_dich_ngan_hang LIKE ?)";
            $term = '%' . $search . '%';
            $types .= 'ssss';
            array_push($params, $term, $term, $term, $term);
        }
        if (in_array($status, ['cho_xu_ly', 'thanh_cong', 'that_bai', 'het_han', 'cho_hoan_tien', 'hoan_tien'], true)) {
            $conditions[] = 't.trang_thai=?';
            $types .= 's';
            $params[] = $status;
        }
        if ($method === 'qr') {
            $conditions[] = "t.phuong_thuc IN ('chuyen_khoan','qr_ngan_hang')";
        } elseif ($method === 'vnpay') {
            $conditions[] = "t.phuong_thuc='vnpay_sandbox'";
        }

        return [implode(' AND ', $conditions), $types, $params];
    }

    private function monthRange(int $thang, int $nam): array
    {
        if ($thang < 1 || $thang > 12 || $nam < 1970 || $nam > 9999) {
            throw new InvalidArgumentException('Tháng hoặc năm không hợp lệ.');
        }
        $start = new DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $nam, $thang));
        return [
            $start->format('Y-m-d H:i:s'),
            $start->modify('+1 month')->format('Y-m-d H:i:s'),
        ];
    }

    private function preparedAll(string $sql, string $types, array $params = []): array
    {
        $statement = mysqli_prepare($this->db, $sql);
        if (!$statement) {
            throw new RuntimeException('Không thể chuẩn bị truy vấn thanh toán.');
        }
        if ($types !== '') {
            $bindArguments = [$statement, $types];
            foreach ($params as &$value) {
                $bindArguments[] = &$value;
            }
            if (!call_user_func_array('mysqli_stmt_bind_param', $bindArguments)) {
                mysqli_stmt_close($statement);
                throw new RuntimeException('Không thể gắn tham số truy vấn thanh toán.');
            }
            unset($value);
        }
        if (!mysqli_stmt_execute($statement)) {
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải dữ liệu thanh toán.');
        }
        $result = mysqli_stmt_get_result($statement);
        if (!$result) {
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể đọc dữ liệu thanh toán.');
        }
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        mysqli_stmt_close($statement);
        return $rows;
    }

    private function preparedOne(string $sql, string $types, array $params = []): ?array
    {
        $rows = $this->preparedAll($sql, $types, $params);
        return $rows[0] ?? null;
    }
}
