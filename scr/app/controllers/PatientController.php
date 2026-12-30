<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/LichHenModel.php';
require_once __DIR__ . '/../models/BacSiModel.php';
require_once __DIR__ . '/../models/ChuyenKhoaModel.php';
require_once __DIR__ . '/../models/ThanhToanModel.php';
require_once __DIR__ . '/../models/HoSoBenhAnModel.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/payment-config.php';

class PatientController extends Controller
{
    private LichHenModel   $lichHenModel;
    private BacSiModel     $bacSiModel;
    private ChuyenKhoaModel $chuyenKhoaModel;
    private ThanhToanModel $thanhToanModel;
    private HoSoBenhAnModel $hoSoModel;
    private UserModel      $userModel;

    public function __construct()
    {
        $this->lichHenModel    = new LichHenModel();
        $this->bacSiModel      = new BacSiModel();
        $this->chuyenKhoaModel = new ChuyenKhoaModel();
        $this->thanhToanModel  = new ThanhToanModel();
        $this->hoSoModel       = new HoSoBenhAnModel();
        $this->userModel       = new UserModel();
    }

    // Dashboard bệnh nhân
    public function dashboard(): void
    {
        $this->requirePatient();
        $userId = (int)$_SESSION['user_id'];

        $stats       = $this->lichHenModel->countByPatient($userId);
        $upcoming    = $this->lichHenModel->getUpcoming($userId, 5);
        $chuyenkhoa  = $this->chuyenKhoaModel->getHomeDirectory(10);
        $featuredDoctors = $this->bacSiModel->getFeaturedForHome(4);

        $this->renderOnly('patient/dashboard', [
            'fullname' => $_SESSION['fullname'] ?? 'Bệnh nhân',
            'tong_lichhen' => $stats['tong'],
            'cho_xac_nhan' => $stats['cho_xac_nhan'],
            'sap_den' => $stats['sap_den'],
            'da_kham' => $stats['da_kham'],
            'upcoming' => $upcoming,
            'chuyenkhoa' => $chuyenkhoa,
            'featuredDoctors' => $featuredDoctors,
        ]);
    }

    // Tìm bác sĩ
    public function timBacSi(): void
    {
        $this->requirePatient();

        $search = isset($_GET['search']) && is_string($_GET['search'])
            ? trim($_GET['search'])
            : '';
        $specialtyValue = $_GET['chuyenkhoa'] ?? '';
        $specialtyId = is_string($specialtyValue) && ctype_digit($specialtyValue)
            ? (int)$specialtyValue
            : 0;
        $visitType = isset($_GET['loai']) && is_string($_GET['loai'])
            ? $_GET['loai']
            : '';
        if (!in_array($visitType, ['', 'tai_phong', 'truc_tuyen'], true)) $visitType = '';
        $priceValue = $_GET['gia_max'] ?? '';
        $maxPrice = is_string($priceValue) && ctype_digit($priceValue)
            ? (int)$priceValue
            : 0;
        $filters = [
            'search' => $search,
            'chuyenkhoa' => $specialtyId,
            'loai' => $visitType,
            'gia_max' => $maxPrice,
        ];

        $bacsi_list = $this->bacSiModel->search($filters);
        $ck_list = $this->chuyenKhoaModel->getActive();
        $specialty_info = $specialtyId > 0
            ? $this->chuyenKhoaModel->getSearchOverview($specialtyId)
            : null;

        $this->renderOnly('patient/tim-bac-si', [
            'bacsi_list' => $bacsi_list,
            'ck_list' => $ck_list,
            'specialty_info' => $specialty_info,
            'search' => $search,
            'chuyenkhoa_id' => $specialtyId,
            'loai' => $visitType,
            'gia_max' => $maxPrice,
        ]);
    }

    public function bacSiDetail(): void
    {
        $this->requirePatient();
        $idValue = $_GET['id'] ?? '';
        $doctorId = is_string($idValue) && is_numeric($idValue) ? (int)$idValue : 0;
        if ($doctorId <= 0) {
            $this->redirect('/CN/tim-bac-si.php');
        }

        $doctor = $this->bacSiModel->findActiveById($doctorId);
        if (!$doctor) {
            $this->redirect('/CN/tim-bac-si.php');
        }

        $schedule = $this->bacSiModel->getWorkingSchedule($doctorId);
        $weeklySchedule = [];
        foreach ($schedule as $shift) {
            $weeklySchedule[$shift['thu_trong_tuan']][] = $shift;
        }

        $doctorName = $doctor['fullname'] ?? 'Bác sĩ';
        $initial = function_exists('mb_substr')
            ? mb_substr($doctorName, 0, 1, 'UTF-8')
            : substr($doctorName, 0, 1);

        $this->renderOnly('patient/bac-si-detail', [
            'doctor' => $doctor,
            'weekly_schedule' => $weeklySchedule,
            'review_count' => $this->bacSiModel->countReviews($doctorId),
            'reviews' => $this->bacSiModel->getRecentReviews($doctorId),
            'weekday_names' => [
                '2' => 'Thứ 2', '3' => 'Thứ 3', '4' => 'Thứ 4',
                '5' => 'Thứ 5', '6' => 'Thứ 6', '7' => 'Thứ 7', 'CN' => 'Chủ nhật',
            ],
            'visit_type_names' => [
                'tai_phong' => 'Khám tại phòng',
                'truc_tuyen' => 'Tư vấn trực tuyến',
            ],
            'doctor_name' => $doctorName,
            'doctor_initial' => $initial,
        ]);
    }

    // Đặt lịch
    public function datLich(): void
    {
        $this->requirePatient();
        $userId = (int)$_SESSION['user_id'];
        $doctorValue = $_GET['bacsi'] ?? '';
        $id_bacsi = is_string($doctorValue) && is_numeric($doctorValue) ? (int)$doctorValue : 0;
        if ($id_bacsi <= 0) {
            $this->redirect('/CN/tim-bac-si.php');
        }

        $bs_data = $this->bacSiModel->findActiveById($id_bacsi);
        if (!$bs_data) {
            $this->redirect('/CN/tim-bac-si.php');
        }

        $scheduled_weekdays = [];
        foreach ($this->bacSiModel->getWorkingSchedule($id_bacsi) as $shift) {
            $weekday = $shift['thu_trong_tuan'];
            if (!isset($scheduled_weekdays[$weekday])) $scheduled_weekdays[$weekday] = [];
            if (!in_array($shift['loai'], $scheduled_weekdays[$weekday], true)) {
                $scheduled_weekdays[$weekday][] = $shift['loai'];
            }
        }

        $postString = static function (string $key): string {
            return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
        };
        $msg = '';
        $msg_type = '';
        $posted_visit_type = $postString('loai_kham');
        $booking_visit_type = in_array($posted_visit_type, ['tai_phong', 'truc_tuyen'], true)
            ? $posted_visit_type
            : 'tai_phong';
        $thoi_diem_thanh_toan = 'ngay';
        $booking_symptoms = $postString('trieu_chung');
        $booking_notes = $postString('ghi_chu');
        $raw_date = $postString('ngay_kham');
        $raw_time = $postString('gio_kham');

        if ($this->isPost()) {
            $paymentChoice = $postString('thoi_diem_thanh_toan');
            $thoi_diem_thanh_toan = $booking_visit_type === 'truc_tuyen'
                ? 'ngay'
                : (in_array($paymentChoice, ['ngay', 'tai_phong'], true) ? $paymentChoice : 'ngay');
            $valid_time = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::00)?$/', $raw_time) === 1;
            $gio_kham = $valid_time && strlen($raw_time) === 5 ? $raw_time . ':00' : $raw_time;
            $slot_ok = false;
            $slot_busy = false;

            if (LichHenModel::isValidBookingDate($raw_date) && $valid_time && $raw_date >= date('Y-m-d')) {
                try {
                    foreach ($this->lichHenModel->loadAvailableBookingSlots($id_bacsi, $raw_date, $booking_visit_type) as $shift) {
                        foreach ($shift['slots'] as $slot) {
                            if ($slot['time'] === $gio_kham) {
                                if ($slot['available']) {
                                    $slot_ok = true;
                                    break 2;
                                }
                                $slot_busy = $slot['reason'] === 'Đã đặt';
                            }
                        }
                    }
                } catch (RuntimeException $exception) {
                    error_log($exception->getMessage());
                    $msg = 'Không thể xác nhận khung giờ lúc này. Vui lòng thử lại.';
                }
            }

            if (!$slot_ok) {
                if ($msg === '') {
                    $msg = $slot_busy
                        ? 'Khung giờ vừa có người đặt, vui lòng chọn giờ khác.'
                        : 'Vui lòng chọn ngày và khung giờ còn trống trong lịch làm việc của bác sĩ.';
                }
                $msg_type = 'danger';
            } else {
                $ma_lichhen = 'LH' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $link_video = '';
                if ($booking_visit_type === 'truc_tuyen') {
                    $link_video = 'https://meet.jit.si/medbook-' . bin2hex(random_bytes(16));
                }

                try {
                    $newId = $this->lichHenModel->createBooking([
                        'ma_lichhen' => $ma_lichhen,
                        'id_benhnhan' => $userId,
                        'id_bacsi' => $id_bacsi,
                        'ngay_kham' => $raw_date,
                        'gio_kham' => $gio_kham,
                        'loai_kham' => $booking_visit_type,
                        'trieu_chung' => $booking_symptoms,
                        'ghi_chu' => $booking_notes,
                        'phi_kham' => (float)$bs_data['gia_kham'],
                        'link_video' => $link_video,
                    ]);
                } catch (BookingConflictException $exception) {
                    $msg = $exception->getMessage();
                    $msg_type = 'danger';
                } catch (RuntimeException $exception) {
                    $msg = 'Có lỗi xảy ra, vui lòng thử lại!';
                    $msg_type = 'danger';
                    error_log($exception->getMessage());
                }

                if (isset($newId)) {
                    if ($thoi_diem_thanh_toan === 'ngay') {
                        $this->redirect('/CN/payment.php?id=' . $newId);
                    }
                    $this->redirect('/CN/lich-hen.php?success=1&id=' . $newId);
                }
            }
        }

        // Tính 3 ngày gần nhất có lịch
        $date_candidates = [];
        $today = new DateTimeImmutable('today');
        for ($i = 0; $i < 60 && count($date_candidates) < 3; $i++) {
            $d = $today->modify("+$i days");
            $wk = LichHenModel::bookingWeekdayKey($d);
            if (in_array($booking_visit_type, $scheduled_weekdays[$wk] ?? [], true)) {
                $date_candidates[] = $d->format('Y-m-d');
            }
        }

        $date_value = LichHenModel::isValidBookingDate($raw_date) && $raw_date >= date('Y-m-d')
            ? $raw_date
            : ($date_candidates[0] ?? '');
        $dateTimestamp = $date_value !== '' ? strtotime($date_value) : false;
        $dateWeekdays = [
            1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4',
            4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ nhật',
        ];
        $hasDate = $dateTimestamp !== false;
        $dateLabel = $hasDate ? date('d/m/Y', $dateTimestamp) : 'Chưa chọn';
        $weekdayLabel = $hasDate ? ($dateWeekdays[(int)date('N', $dateTimestamp)] ?? '') : '';
        $timeLabel = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::00)?$/', $raw_time) === 1
            ? substr($raw_time, 0, 5)
            : 'Chưa chọn';

        $this->renderOnly('patient/dat-lich', [
            'id_bacsi' => $id_bacsi,
            'bs_data' => $bs_data,
            'scheduled_weekdays' => $scheduled_weekdays,
            'booking_visit_type' => $booking_visit_type,
            'booking_date_candidates' => $date_candidates,
            'booking_date_value' => $date_value,
            'booking_time_value' => $raw_time,
            'booking_symptoms' => $booking_symptoms,
            'booking_notes' => $booking_notes,
            'thoi_diem_thanh_toan' => $thoi_diem_thanh_toan,
            'booking_has_date' => $hasDate,
            'booking_date_label' => $dateLabel,
            'booking_weekday_label' => $weekdayLabel,
            'booking_time_label' => $timeLabel,
            'msg' => $msg,
            'msg_type' => $msg_type,
        ]);
    }

    // Danh sách lịch hẹn
    public function lichHen(): void
    {
        $this->requirePatient();
        $userId = (int)$_SESSION['user_id'];
        $this->lichHenModel->expireUnpaidAppointments($userId);
        $queryString = static function (string $key, string $default = ''): string {
            return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
        };
        $cancelValue = $_GET['huy'] ?? '';
        $huy = is_string($cancelValue) && is_numeric($cancelValue) ? (int)$cancelValue : 0;
        if ($huy > 0) {
            $reason = $queryString('ly_do', 'Bệnh nhân hủy');
            $this->lichHenModel->cancelForPatient($huy, $userId, $reason);
            $this->redirect('/CN/lich-hen.php?huy_ok=1');
        }

        $filter = $queryString('tab', $queryString('filter', 'all'));
        if (!in_array($filter, ['all', 'sapden', 'hoantatnh', 'dahuy'], true)) $filter = 'all';
        $search = $queryString('q');
        $search = function_exists('mb_substr')
            ? mb_substr($search, 0, 100, 'UTF-8')
            : substr($search, 0, 100);
        $visitType = $queryString('loai', 'all');
        if (!in_array($visitType, ['all', 'truc_tuyen', 'tai_phong'], true)) $visitType = 'all';
        $sort = $queryString('sort', 'newest');
        if (!in_array($sort, ['newest', 'oldest'], true)) $sort = 'newest';
        $pageValue = $_GET['page'] ?? '1';
        $page = is_string($pageValue) && preg_match('/^\d+$/', $pageValue) === 1
            ? max(1, (int)$pageValue)
            : 1;
        $pageSize = 6;
        $totalFiltered = $this->lichHenModel->countForPatientPage($userId, $filter, $search, $visitType);
        $pageCount = max(1, (int)ceil($totalFiltered / $pageSize));
        $page = min($page, $pageCount);
        $offset = ($page - 1) * $pageSize;
        $appointments = $this->lichHenModel->findForPatientPage(
            $userId,
            $filter,
            $search,
            $visitType,
            $pageSize,
            $offset,
            $sort
        );
        $appointmentStats = $this->lichHenModel->getPatientAppointmentSummary($userId);
        $completedIds = [];
        foreach ($appointments as $appointment) {
            if ($appointment['trangthai'] === 'hoan_thanh') {
                $completedIds[] = (int)$appointment['id'];
            }
        }

        $year = (int)date('Y');
        $month = (int)date('n');
        $monthStart = date('Y-m-01');
        $appointmentDays = $this->lichHenModel->getPatientAppointmentDays($userId, $year, $month);
        $appointmentDayMap = array_fill_keys($appointmentDays, true);
        $appointmentLabels = $appointmentDays;
        sort($appointmentLabels);
        $monthNames = [
            1 => 'Tháng 1', 2 => 'Tháng 2', 3 => 'Tháng 3', 4 => 'Tháng 4',
            5 => 'Tháng 5', 6 => 'Tháng 6', 7 => 'Tháng 7', 8 => 'Tháng 8',
            9 => 'Tháng 9', 10 => 'Tháng 10', 11 => 'Tháng 11', 12 => 'Tháng 12',
        ];
        $paginationPages = [];
        if ($pageCount <= 7) {
            $paginationPages = range(1, $pageCount);
        } else {
            $paginationPages[] = 1;
            $pageWindowStart = max(2, $page - 1);
            $pageWindowEnd = min($pageCount - 1, $page + 1);
            if ($pageWindowStart > 2) {
                $paginationPages[] = '…';
            }
            for ($pageNumber = $pageWindowStart; $pageNumber <= $pageWindowEnd; $pageNumber++) {
                $paginationPages[] = $pageNumber;
            }
            if ($pageWindowEnd < $pageCount - 1) {
                $paginationPages[] = '…';
            }
            $paginationPages[] = $pageCount;
        }

        $this->renderOnly('patient/lich-hen', [
            'lichhen_list' => $appointments,
            'appointment_stats' => $appointmentStats,
            'review_ratings_by_appointment' => $this->lichHenModel->getReviewRatingsByAppointmentIds($userId, $completedIds),
            'csrf_token' => medbookCsrfToken(),
            'appointment_list_count' => count($appointments),
            'total_filtered' => $totalFiltered,
            'range_start' => $totalFiltered > 0 ? $offset + 1 : 0,
            'range_end' => min($offset + count($appointments), $totalFiltered),
            'filter' => $filter,
            'search_query' => $search,
            'visit_type' => $visitType,
            'sort_order' => $sort,
            'page' => $page,
            'page_count' => $pageCount,
            'pagination_pages' => $paginationPages,
            'calendar_year' => $year,
            'calendar_month' => $month,
            'calendar_today' => (int)date('j'),
            'calendar_month_start' => $monthStart,
            'calendar_days_in_month' => (int)date('t'),
            'calendar_start_offset' => (int)date('N', strtotime($monthStart)) - 1,
            'calendar_previous_month_days' => (int)date('t', strtotime($monthStart . ' -1 month')),
            'calendar_cell_count' => (int)(ceil(((int)date('N', strtotime($monthStart)) - 1 + (int)date('t')) / 7) * 7),
            'calendar_month_title' => $monthNames[$month] . ', ' . $year,
            'calendar_appointment_days' => $appointmentDayMap,
            'calendar_appointment_label' => $appointmentLabels
                ? implode(', ', $appointmentLabels) . '/' . date('m')
                : 'Chưa có',
        ]);
    }

    // Thanh toán
    public function thanhToan(): void
    {
        $this->requirePatient();
        $userId = (int)$_SESSION['user_id'];
        $idValue = $_GET['id'] ?? '';
        $id_lichhen = is_string($idValue) && is_numeric($idValue) ? (int)$idValue : 0;
        if ($id_lichhen <= 0) {
            $this->redirect('/CN/lich-hen.php');
        }

        $this->lichHenModel->expireUnpaidAppointments($userId);
        $lh = $this->lichHenModel->findPatientPaymentDetails($id_lichhen, $userId);
        if (!$lh) {
            $this->redirect('/CN/lich-hen.php');
        }

        $this->thanhToanModel->expireSandboxPendingForAppointment($id_lichhen, $userId);
        $tt = $this->thanhToanModel->findByLichHen($id_lichhen, $userId);
        $msg = ''; $msg_type = '';
        $config = medbookPaymentConfig();

        if ($this->isPost() && isset($_POST['xac_nhan_chuyen_khoan'])) {
            if (!medbookCsrfVerify()) {
                $msg = 'Phiên thanh toán không hợp lệ. Vui lòng tải lại trang.';
                $msg_type = 'danger';
            } else {
                try {
                    $bankReference = $this->post('ma_giao_dich_ngan_hang');
                    if (preg_match('/^[A-Za-z0-9._\/-]{0,100}$/', $bankReference) !== 1) {
                        throw new RuntimeException('Mã giao dịch chuyển khoản không hợp lệ.');
                    }
                    $paymentId = $this->thanhToanModel->createOrUpdateQrPending(
                        $id_lichhen,
                        $userId,
                        (float)$lh['phi_kham']
                    );
                    if (!$this->thanhToanModel->markQrSubmitted($paymentId, $userId, $bankReference)) {
                        throw new RuntimeException('Không thể gửi yêu cầu xác nhận chuyển khoản.');
                    }
                    $this->redirect('/CN/payment.php?id=' . $id_lichhen . '&sent=1');
                } catch (RuntimeException $exception) {
                    error_log($exception->getMessage());
                    $msg = $exception->getMessage() === 'Mã giao dịch chuyển khoản không hợp lệ.'
                        ? $exception->getMessage()
                        : 'Không thể gửi yêu cầu. Có thể lịch hẹn đã có giao dịch đang chờ xử lý.';
                    $msg_type = 'danger';
                }
            }
        }

        $sandboxFlag = isset($_GET['sandbox']) && is_string($_GET['sandbox'])
            ? $_GET['sandbox']
            : '';
        if ($sandboxFlag !== '') {
            $sandboxMessage = [
                'missing' => 'VNPay Sandbox chưa có đủ mã website và HashSecret trong cấu hình riêng.',
                'pending' => 'Lịch hẹn đã có giao dịch chờ xử lý. Hãy kiểm tra trạng thái trước khi thử lại để tránh thanh toán trùng.',
                'error' => 'Không thể khởi tạo giao dịch Sandbox. Vui lòng kiểm tra cấu hình và nhật ký máy chủ.',
            ][$sandboxFlag] ?? '';
            if ($sandboxMessage !== '') {
                $msg = $sandboxMessage;
                $msg_type = $sandboxFlag === 'missing' ? 'warning' : 'danger';
            }
        }

        $transferContent = 'MEDBOOK ' . $lh['ma_lichhen'];
        $bank = [
            'ten'      => $config['bank_name'],
            'stk'      => $config['bank_account'],
            'chu_tk'   => $config['bank_owner'],
            'noi_dung' => $transferContent,
        ];
        $qr_url = "https://img.vietqr.io/image/{$config['bank_bin']}-{$bank['stk']}-compact2.jpg?"
            . "amount=" . (int)$lh['phi_kham'] . "&addInfo=".urlencode($bank['noi_dung'])
            . "&accountName=".urlencode($bank['chu_tk']);

        $da_thanh_toan = $lh['thanh_toan'] === 'da_thanh_toan' || ($tt && $tt['trang_thai'] === 'thanh_cong');
        $cho_xu_ly     = $tt && $tt['trang_thai'] === 'cho_xu_ly';
        $isSandboxPayment = $tt && ($tt['moi_truong'] ?? '') === 'thu_nghiem'
            && ($tt['phuong_thuc'] ?? '') === 'vnpay_sandbox';
        $isLegacyPaymentDraft = $cho_xu_ly
            && ($tt['moi_truong'] ?? 'thuc') === 'thuc'
            && in_array(($tt['phuong_thuc'] ?? ''), ['tien_mat', 'chuyen_khoan', 'gia_lap'], true)
            && empty($tt['ma_giao_dich'])
            && empty($tt['ma_giao_dich_ngan_hang'])
            && ($tt['updated_at'] ?? null) === null;
        $isQrPaymentPending = $cho_xu_ly
            && !$isSandboxPayment
            && !$isLegacyPaymentDraft
            && in_array(($tt['phuong_thuc'] ?? ''), ['qr_ngan_hang', 'chuyen_khoan'], true);
        $isOtherPaymentPending = $cho_xu_ly
            && !$isSandboxPayment
            && !$isLegacyPaymentDraft
            && !$isQrPaymentPending;
        $sandboxExpired = $isSandboxPayment && ($tt['trang_thai'] ?? '') === 'het_han';
        $sandboxPendingActive = $cho_xu_ly && $isSandboxPayment && !$sandboxExpired;
        $sandboxPendingUnverified = $sandboxPendingActive;
        $sandboxFailureReason = (string)($tt['ly_do_tu_choi'] ?? '');
        $sandboxCancelled = $isSandboxPayment
            && ($tt['trang_thai'] ?? '') === 'that_bai'
            && (strpos($sandboxFailureReason, 'hủy giao dịch') !== false
                || preg_match('/ma phan hoi 24(?:\D|$)/', $sandboxFailureReason) === 1);
        $sandboxGatewayExpired = $isSandboxPayment
            && ($tt['trang_thai'] ?? '') === 'that_bai'
            && (strpos($sandboxFailureReason, 'đã hết hạn') !== false
                || preg_match('/ma phan hoi 11(?:\D|$)/', $sandboxFailureReason) === 1);
        $sandboxExpired = $sandboxExpired || $sandboxGatewayExpired;
        if ($da_thanh_toan) {
            $paymentStatusText = $isSandboxPayment
                ? 'Đã thanh toán (thử nghiệm)'
                : 'Đã thanh toán';
        } elseif ($sandboxCancelled) {
            $paymentStatusText = 'Giao dịch đã bị hủy';
        } elseif ($sandboxPendingUnverified && $sandboxExpired) {
            $paymentStatusText = 'Quá hạn, đang chờ VNPay đối soát';
        } elseif ($sandboxExpired) {
            $paymentStatusText = 'Giao dịch Sandbox hết hạn';
        } elseif ($sandboxPendingActive) {
            $paymentStatusText = 'Đang xử lý VNPay Sandbox';
        } elseif ($isQrPaymentPending) {
            $paymentStatusText = 'Chờ xác nhận chuyển khoản';
        } elseif ($isOtherPaymentPending) {
            $paymentStatusText = 'Giao dịch đang chờ xử lý';
        } elseif (($tt['trang_thai'] ?? '') === 'that_bai') {
            $paymentStatusText = 'Thanh toán thất bại';
        } else {
            $paymentStatusText = 'Chưa thanh toán';
        }
        $isPaymentFailed = !$sandboxPendingUnverified
            && ($sandboxExpired || ($tt['trang_thai'] ?? '') === 'that_bai');
        $paymentStatusClass = $da_thanh_toan
            ? 'is-paid'
            : ($isPaymentFailed
                ? 'is-failed'
                : (($sandboxPendingUnverified || $isQrPaymentPending || $isOtherPaymentPending) ? 'is-pending' : 'is-unpaid'));
        $selectedPaymentMethod = $isSandboxPayment
            && ($cho_xu_ly || in_array(($tt['trang_thai'] ?? ''), ['that_bai', 'het_han'], true))
            ? 'sandbox'
            : 'qr';
        $csrf_token = medbookCsrfToken();
        $sandbox_ready = $config['vnp_tmn_code'] !== '' && $config['vnp_hash_secret'] !== '';
        $sandbox_can_start = $sandbox_ready
            && !$da_thanh_toan
            && !$sandboxPendingUnverified
            && !$isQrPaymentPending
            && !$isOtherPaymentPending;
        $sandboxTransactionReference = $isSandboxPayment
            ? (string)($tt['ma_tham_chieu_cong_thanh_toan'] ?? $tt['ma_giao_dich'] ?? '')
            : '';
        $sandboxStatusToken = $sandboxTransactionReference !== '' && $config['vnp_hash_secret'] !== ''
            ? hash_hmac('sha256', $sandboxTransactionReference, $config['vnp_hash_secret'])
            : '';

        $this->renderOnly('patient/thanh-toan', [
            'lh'           => $lh,
            'tt'           => $tt,
            'bank'         => $bank,
            'qr_url'       => $qr_url,
            'da_thanh_toan'=> $da_thanh_toan,
            'cho_xu_ly'    => $cho_xu_ly,
            'is_sandbox_payment' => $isSandboxPayment,
            'is_qr_payment_pending' => $isQrPaymentPending,
            'is_other_payment_pending' => $isOtherPaymentPending,
            'sandbox_expired' => $sandboxExpired,
            'sandbox_cancelled' => $sandboxCancelled,
            'sandbox_pending_active' => $sandboxPendingActive,
            'sandbox_pending_unverified' => $sandboxPendingUnverified,
            'sandbox_can_start' => $sandbox_can_start,
            'sandbox_transaction_reference' => $sandboxTransactionReference,
            'sandbox_status_token' => $sandboxStatusToken,
            'payment_status_text' => $paymentStatusText,
            'payment_status_class' => $paymentStatusClass,
            'selected_payment_method' => $selectedPaymentMethod,
            'msg'          => $msg,
            'msg_type'     => $msg_type,
            'csrf_token'   => $csrf_token,
            'sandbox_ready'=> $sandbox_ready,
        ]);
    }

    public function phieuThanhToan(): void
    {
        $this->requirePatient();
        $appointmentId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
        $patientId = (int)$_SESSION['user_id'];
        $lh = $this->lichHenModel->findPatientPaymentDetails($appointmentId, $patientId);
        if (!$lh) {
            $this->redirect('/CN/lich-hen.php');
        }
        $tt = $this->thanhToanModel->findByLichHen($appointmentId, $patientId);

        $lh['ten_ck'] = $lh['ten_ck'] ?? '';
        $lh['ten_chuyenkhoa'] = $lh['ten_ck'];
        $lh['phone'] = $lh['phone_benhnhan'] ?? '';
        $lh['email'] = $lh['email_benhnhan'] ?? '';

        $this->renderOnly('admin/invoice', [
            'lh' => $lh,
            'tt' => $tt,
        ]);
    }

    // Hồ sơ bệnh án
    public function hoSoBenhAn(): void
    {
        $this->requirePatient();
        $userId = (int)$_SESSION['user_id'];
        $idValue = $_GET['id'] ?? '';
        $appointmentId = is_string($idValue) && is_numeric($idValue) ? (int)$idValue : 0;
        $detail = $appointmentId > 0
            ? $this->hoSoModel->findByLichHenAndPatient($appointmentId, $userId)
            : null;

        $this->renderOnly('patient/ho-so-benh-an', [
            'detail' => $detail,
            'patient' => $this->userModel->findPatientContact($userId),
            'hoso_list' => $this->hoSoModel->findByPatient($userId),
            'record_stats' => $this->hoSoModel->getPatientSummary($userId),
        ]);
    }

    // Video call
    public function videoCall(): void
    {
        $this->requireLogin();
        $userId = (int)$_SESSION['user_id'];
        $role = $_SESSION['role'] ?? '';

        if (!in_array($role, ['bacsi', 'benhnhan'], true)) {
            $this->redirect('/CN/index.php');
        }

        $id_lichhen = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id_lichhen <= 0) {
            $this->redirect($role === 'bacsi' ? '/CN/bacsi/index.php' : '/CN/index.php');
        }

        $lichhen = $this->lichHenModel->findForVideoCall($id_lichhen, $userId, $role);
        $back_url = $role === 'bacsi' ? '/CN/bacsi/index.php' : '/CN/lich-hen.php';

        if (!$lichhen) {
            $this->renderOnly('shared/video-call', [
                'lichhen' => null,
                'back_url' => $back_url,
            ]);
            return;
        }

        $video_link = trim((string)($lichhen['link_video'] ?? ''));
        $room_name = '';
        $legacy_link = '';

        if (preg_match('~^https://meet\.jit\.si/([a-zA-Z0-9_-]+)/?$~', $video_link, $matches)) {
            $room_name = $matches[1];
        } else {
            $link_parts = parse_url($video_link);
            if (
                is_array($link_parts)
                && ($link_parts['scheme'] ?? '') === 'https'
                && strtolower($link_parts['host'] ?? '') === 'meet.google.com'
            ) {
                $legacy_link = $video_link;
            }
        }

        $this->renderOnly('shared/video-call', [
            'lichhen' => $lichhen,
            'role' => $role,
            'fullname' => $_SESSION['fullname'] ?? '',
            'room_name' => $room_name,
            'legacy_link' => $legacy_link,
            'back_url' => $back_url,
            'id_lichhen' => $id_lichhen,
        ]);
    }

    // Profile
    public function profile(): void
    {
        $this->requireLogin();
        $userId = (int)$_SESSION['user_id'];
        $msg = ''; $msg_type = '';

        if ($this->isPost()) {
            $postValue = static function (string $key, string $default = ''): string {
                return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : $default;
            };
            $fullname = trim($postValue('fullname'));
            try {
                $this->userModel->updateProfile($userId, [
                    'fullname' => $fullname,
                    'phone' => trim($postValue('phone')),
                    'gender' => $postValue('gender', 'Nam'),
                    'ngaysinh' => $postValue('ngaysinh'),
                    'diachi' => trim($postValue('diachi')),
                ]);
                $_SESSION['fullname'] = $fullname;
                $msg = 'Cập nhật thông tin thành công!';
                $msg_type = 'success';

                $newPassword = $postValue('new_password');
                if ($newPassword !== '') {
                    $oldPassword = $postValue('old_password');
                    $confirmPassword = $postValue('confirm_new_password');
                    if (!$this->userModel->verifyPassword($userId, $oldPassword)) {
                        $msg = 'Mật khẩu hiện tại không đúng!';
                        $msg_type = 'danger';
                    } elseif ($newPassword !== $confirmPassword) {
                        $msg = 'Mật khẩu mới không khớp!';
                        $msg_type = 'danger';
                    } else {
                        $this->userModel->updatePassword($userId, $newPassword);
                        $msg = 'Cập nhật thông tin và mật khẩu thành công!';
                    }
                }
            } catch (RuntimeException $exception) {
                error_log($exception->getMessage());
                $msg = 'Cập nhật thất bại. Vui lòng thử lại.';
                $msg_type = 'danger';
            }
        }

        $user = $this->userModel->findById($userId);
        $roleBadges = [
            'admin' => 'QUẢN TRỊ VIÊN',
            'bacsi' => 'BÁC SĨ',
            'benhnhan' => 'BỆNH NHÂN',
        ];
        $this->renderOnly('shared/profile', [
            'user' => $user,
            'role_badge' => $roleBadges[$_SESSION['role'] ?? ''] ?? 'MEDBOOK',
            'msg' => $msg,
            'msg_type' => $msg_type,
        ]);
    }

    // Đánh giá
    public function danhGia(): void
    {
        $this->requirePatient();
        $userId = (int)$_SESSION['user_id'];
        $idValue = $_GET['lichhen'] ?? ($_POST['lichhen'] ?? '');
        $appointmentId = is_string($idValue) && is_numeric($idValue) ? (int)$idValue : 0;
        $lh = $appointmentId > 0 ? $this->lichHenModel->findById($appointmentId) : null;
        if (
            !$lh
            || (int)$lh['id_benhnhan'] !== $userId
            || $lh['trangthai'] !== 'hoan_thanh'
        ) {
            $this->redirect('/CN/lich-hen.php');
        }
        if ($this->lichHenModel->hasReview($appointmentId)) {
            $this->redirect('/CN/lich-hen.php?msg=da_danh_gia');
        }

        $lh['ten_ck'] = $lh['ten_chuyenkhoa'] ?? '';
        $msg = '';
        $msg_type = '';
        $csrf_token = medbookCsrfToken();
        if ($this->isPost()) {
            if (!medbookCsrfVerify()) {
                $msg = 'Phiên gửi đánh giá đã hết hạn. Vui lòng tải lại trang và thử lại.';
                $msg_type = 'danger';
            } else {
                $starValue = $_POST['so_sao'] ?? '';
                $stars = is_string($starValue) && preg_match('/^[1-5]$/', $starValue) === 1
                    ? (int)$starValue
                    : 0;
                $comment = isset($_POST['nhan_xet']) && is_string($_POST['nhan_xet'])
                    ? trim($_POST['nhan_xet'])
                    : '';
                $commentLength = LichHenModel::reviewCommentLength($comment);

                if ($stars < 1 || $stars > 5) {
                    $msg = 'Vui lòng chọn số sao từ 1 đến 5.';
                    $msg_type = 'danger';
                } elseif ($commentLength > 300) {
                    $msg = 'Nhận xét không được vượt quá 300 ký tự.';
                    $msg_type = 'danger';
                } else {
                    try {
                        if ($this->lichHenModel->createReview(
                            $appointmentId,
                            $userId,
                            (int)$lh['bacsi_id'],
                            $stars,
                            $comment
                        )) {
                            $this->redirect('/CN/lich-hen.php?msg=danh_gia_ok');
                        }
                        $this->redirect('/CN/lich-hen.php?msg=da_danh_gia');
                    } catch (RuntimeException $exception) {
                        error_log($exception->getMessage());
                        $msg = 'Không thể gửi đánh giá lúc này. Vui lòng thử lại.';
                        $msg_type = 'danger';
                    }
                }
            }
        }

        $this->renderOnly('patient/danh-gia', [
            'lh' => $lh,
            'msg' => $msg,
            'msg_type' => $msg_type,
            'csrf_token' => $csrf_token,
        ]);
    }
}
