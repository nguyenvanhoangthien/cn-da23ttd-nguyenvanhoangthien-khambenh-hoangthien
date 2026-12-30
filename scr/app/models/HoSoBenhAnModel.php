<?php
require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/Database.php';

class HoSoBenhAnModel extends Model
{
    private string $detailSelect =
        "SELECT h.*, l.ngay_kham, l.gio_kham, l.loai_kham, l.ma_lichhen, l.trieu_chung,
                u.fullname AS ten_bacsi, u.phone AS phone_bacsi,
                ck.ten AS ten_chuyenkhoa, b.hoc_vi, b.noi_cong_tac";

    private string $detailFrom =
        "FROM hoso_benhan h
         LEFT JOIN lichhen l ON h.id_lichhen=l.id
         LEFT JOIN bacsi b ON h.id_bacsi=b.id
         LEFT JOIN users u ON b.user_id=u.id
         LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa=ck.id";

    public function findByPatient(int $userId): array
    {
        return $this->fetchAll(
            "{$this->detailSelect} {$this->detailFrom}
             WHERE h.id_benhnhan=$userId ORDER BY h.created_at DESC"
        );
    }

    public function findByLichHenAndPatient(int $lichHenId, int $userId): ?array
    {
        return $this->fetchOne(
            "{$this->detailSelect} {$this->detailFrom}
             WHERE h.id_lichhen=$lichHenId AND h.id_benhnhan=$userId"
        );
    }

    public function getPatientSummary(int $userId): array
    {
        return $this->fetchOne(
            "SELECT COUNT(h.id) AS total,
                    COUNT(DISTINCT b.id_chuyenkhoa) AS specialties,
                    MAX(l.ngay_kham) AS latest_visit
             FROM hoso_benhan h
             LEFT JOIN lichhen l ON h.id_lichhen=l.id
             LEFT JOIN bacsi b ON h.id_bacsi=b.id
             WHERE h.id_benhnhan=$userId"
        ) ?? ['total' => 0, 'specialties' => 0, 'latest_visit' => null];
    }

    public function findByLichHen(int $lichHenId): ?array
    {
        $statement = mysqli_prepare($this->db, 'SELECT * FROM hoso_benhan WHERE id_lichhen=? LIMIT 1');
        if (!$statement) {
            throw new RuntimeException('Không thể tải hồ sơ bệnh án: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'i', $lichHenId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải hồ sơ bệnh án: ' . $error);
        }
        $result = mysqli_stmt_get_result($statement);
        $record = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($statement);
        return $record ?: null;
    }

    public function findRecentForPatientAndDoctor(int $patientId, int $doctorId, int $excludeAppointmentId): array
    {
        $statement = mysqli_prepare(
            $this->db,
            "SELECT l.id, l.ma_lichhen, l.ngay_kham, l.gio_kham, h.chan_doan
             FROM lichhen l
             LEFT JOIN hoso_benhan h ON h.id_lichhen=l.id
             WHERE l.id_benhnhan=? AND l.id_bacsi=? AND l.id<>? AND l.trangthai='hoan_thanh'
             ORDER BY l.ngay_kham DESC, l.gio_kham DESC, l.id DESC
             LIMIT 3"
        );
        if (!$statement) {
            throw new RuntimeException('Không thể tải lịch sử khám gần đây: ' . mysqli_error($this->db));
        }
        mysqli_stmt_bind_param($statement, 'iii', $patientId, $doctorId, $excludeAppointmentId);
        if (!mysqli_stmt_execute($statement)) {
            $error = mysqli_stmt_error($statement);
            mysqli_stmt_close($statement);
            throw new RuntimeException('Không thể tải lịch sử khám gần đây: ' . $error);
        }
        $result = mysqli_stmt_get_result($statement);
        $records = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
        mysqli_stmt_close($statement);
        return $records;
    }

    public function saveOrUpdate(int $lichHenId, int $userId, int $bacsiId, array $data): void
    {
        $diagnosis = (string)($data['chan_doan'] ?? '');
        $advice = (string)($data['loi_khuyen'] ?? '');
        $results = (string)($data['ket_qua'] ?? '');
        $followUpDays = isset($data['tai_kham']) && (int)$data['tai_kham'] > 0
            ? (int)$data['tai_kham']
            : null;
        $prescriptions = json_encode($data['thuoc'] ?? [], JSON_UNESCAPED_UNICODE);
        if (!is_string($prescriptions)) {
            throw new RuntimeException('Không thể mã hóa đơn thuốc.');
        }

        if (!mysqli_begin_transaction($this->db)) {
            throw new RuntimeException('Không thể bắt đầu lưu hồ sơ bệnh án.');
        }
        try {
            $lookup = mysqli_prepare(
                $this->db,
                'SELECT id FROM hoso_benhan WHERE id_lichhen=? AND id_benhnhan=? AND id_bacsi=? LIMIT 1 FOR UPDATE'
            );
            if (!$lookup) {
                throw new RuntimeException('Không thể kiểm tra hồ sơ bệnh án: ' . mysqli_error($this->db));
            }
            mysqli_stmt_bind_param($lookup, 'iii', $lichHenId, $userId, $bacsiId);
            if (!mysqli_stmt_execute($lookup)) {
                $error = mysqli_stmt_error($lookup);
                mysqli_stmt_close($lookup);
                throw new RuntimeException('Không thể kiểm tra hồ sơ bệnh án: ' . $error);
            }
            $lookupResult = mysqli_stmt_get_result($lookup);
            $existing = $lookupResult ? mysqli_fetch_assoc($lookupResult) : null;
            mysqli_stmt_close($lookup);

            if ($existing) {
                $statement = mysqli_prepare(
                    $this->db,
                    'UPDATE hoso_benhan
                     SET chan_doan=?, don_thuoc=?, loi_khuyen=?, ket_qua_xet_nghiem=?, tai_kham_sau=?
                     WHERE id=? AND id_lichhen=? AND id_benhnhan=? AND id_bacsi=?'
                );
                if (!$statement) {
                    throw new RuntimeException('Không thể chuẩn bị cập nhật hồ sơ: ' . mysqli_error($this->db));
                }
                $recordId = (int)$existing['id'];
                mysqli_stmt_bind_param(
                    $statement,
                    'ssssiiiii',
                    $diagnosis,
                    $prescriptions,
                    $advice,
                    $results,
                    $followUpDays,
                    $recordId,
                    $lichHenId,
                    $userId,
                    $bacsiId
                );
            } else {
                $statement = mysqli_prepare(
                    $this->db,
                    'INSERT INTO hoso_benhan
                        (id_lichhen, id_benhnhan, id_bacsi, chan_doan, don_thuoc, loi_khuyen, ket_qua_xet_nghiem, tai_kham_sau)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                if (!$statement) {
                    throw new RuntimeException('Không thể chuẩn bị tạo hồ sơ: ' . mysqli_error($this->db));
                }
                mysqli_stmt_bind_param(
                    $statement,
                    'iiissssi',
                    $lichHenId,
                    $userId,
                    $bacsiId,
                    $diagnosis,
                    $prescriptions,
                    $advice,
                    $results,
                    $followUpDays
                );
            }

            if (!mysqli_stmt_execute($statement)) {
                $error = mysqli_stmt_error($statement);
                mysqli_stmt_close($statement);
                throw new RuntimeException('Không thể lưu hồ sơ bệnh án: ' . $error);
            }
            mysqli_stmt_close($statement);
            if (!mysqli_commit($this->db)) {
                throw new RuntimeException('Không thể hoàn tất lưu hồ sơ bệnh án.');
            }
        } catch (Throwable $exception) {
            mysqli_rollback($this->db);
            throw $exception;
        }
    }
}
