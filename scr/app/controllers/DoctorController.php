<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/BacSiModel.php';
require_once __DIR__ . '/../models/LichHenModel.php';
require_once __DIR__ . '/../models/HoSoBenhAnModel.php';
require_once __DIR__ . '/../models/ChuyenKhoaModel.php';
require_once __DIR__ . '/../../includes/csrf.php';

class DoctorController extends Controller
{
    private BacSiModel      $bacSiModel;
    private LichHenModel    $lichHenModel;
    private HoSoBenhAnModel $hoSoModel;
    private ChuyenKhoaModel $chuyenKhoaModel;

    public function __construct()
    {
        $this->bacSiModel      = new BacSiModel();
        $this->lichHenModel    = new LichHenModel();
        $this->hoSoModel       = new HoSoBenhAnModel();
        $this->chuyenKhoaModel = new ChuyenKhoaModel();
    }

    // Dashboard
    public function dashboard(): void
    {
        $this->requireDoctor();
        $userId = (int)$_SESSION['user_id'];
        $bs     = $this->bacSiModel->getOrCreate($userId);
        $id_bacsi = (int)$bs['id'];

        $stats   = $this->lichHenModel->getDoctorAppointmentSummary($id_bacsi);
        $pending = $this->lichHenModel->findByDoctor($id_bacsi, 'cho_thanh_toan');
        $today   = $this->lichHenModel->getTodayByDoctor($id_bacsi);

        $this->render('doctor/dashboard', [
            'bacsi' => $bs,
            'fullname' => $_SESSION['fullname'] ?? 'Bác sĩ',
            'tong_lichhen' => (int)$stats['total'],
            'cho_duyet' => (int)$stats['pending'],
            'hom_nay' => (int)$stats['today'],
            'sap_toi' => (int)$stats['confirmed'],
            'hoan_thanh' => (int)$stats['completed'],
            'pending' => array_slice($pending, 0, 5),
            'today' => $today,
        ], 'none');
    }

    // Quản lý lịch hẹn
    public function lichHen(): void
    {
        $this->requireDoctor();
        $bs       = $this->bacSiModel->getOrCreate((int)$_SESSION['user_id']);
        $id_bacsi = (int)$bs['id'];
        $queryString = static function (string $key, string $default = ''): string {
            return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
        };
        $this->lichHenModel->expireUnpaidAppointments(null, $id_bacsi);
        if ($this->isPost() && isset($_POST['huy_lich'])) {
            if (!medbookCsrfVerify()) {
                $this->redirect('/CN/bacsi/lich-hen.php?msg=csrf_loi');
            }
            $cancelId = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT);
            $reason = isset($_POST['ly_do_huy']) && is_string($_POST['ly_do_huy'])
                ? trim($_POST['ly_do_huy'])
                : '';
            try {
                if (!$cancelId || $cancelId < 1
                    || !$this->lichHenModel->cancelForDoctor((int)$cancelId, $id_bacsi, $reason)) {
                    $this->redirect('/CN/bacsi/lich-hen.php?msg=huy_khong_hop_le');
                }
                $this->redirect('/CN/bacsi/lich-hen.php?msg=huy_ok');
            } catch (InvalidArgumentException $exception) {
                $this->redirect('/CN/bacsi/lich-hen.php?msg=ly_do_loi');
            } catch (RuntimeException $exception) {
                error_log($exception->getMessage());
                $this->redirect('/CN/bacsi/lich-hen.php?msg=huy_loi');
            }
        }

        if ($this->isPost() && isset($_POST['hoan_thanh'])) {
            if (!medbookCsrfVerify()) {
                $this->redirect('/CN/bacsi/lich-hen.php?msg=csrf_loi');
            }
            $completeId = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT);
            if ($completeId && $completeId > 0) {
                try {
                    if ($this->lichHenModel->completeForDoctor($completeId, $id_bacsi)) {
                        $this->redirect('/CN/bacsi/ke-don-thuoc.php?lichhen=' . $completeId . '&msg=hoan_thanh');
                    }
                } catch (RuntimeException $exception) {
                    error_log($exception->getMessage());
                }
            }
            $this->redirect('/CN/bacsi/lich-hen.php?msg=hoan_thanh_loi');
        }

        $filter = $queryString('filter', 'sap_toi');
        $validFilters = ['all', 'sap_toi', 'hom_nay', 'hoan_thanh', 'da_huy'];
        if (!in_array($filter, $validFilters, true)) $filter = 'sap_toi';
        $searchTerm = $queryString('search');
        $searchTerm = function_exists('mb_substr')
            ? mb_substr($searchTerm, 0, 100, 'UTF-8')
            : substr($searchTerm, 0, 100);
        $dateFilter = $queryString('date', 'all');
        if (!in_array($dateFilter, ['all', 'today', 'week'], true)) $dateFilter = 'all';
        $typeFilter = $queryString('type', 'all');
        if (!in_array($typeFilter, ['all', 'tai_phong', 'truc_tuyen'], true)) $typeFilter = 'all';
        $defaultSort = in_array($filter, ['sap_toi', 'hom_nay'], true) ? 'oldest' : 'newest';
        $sort = $queryString('sort', $defaultSort);
        if (!in_array($sort, ['newest', 'oldest'], true)) $sort = $defaultSort;

        $totalFiltered = $this->lichHenModel->countForDoctor(
            $id_bacsi,
            $filter,
            $searchTerm,
            $dateFilter,
            $typeFilter
        );
        $perPage = 8;
        $pageCount = max(1, (int)ceil($totalFiltered / $perPage));
        $pageValue = $queryString('page', '1');
        $requestedPage = preg_match('/^[1-9]\d*$/', $pageValue) ? (int)$pageValue : 1;
        $currentPage = min($requestedPage, $pageCount);

        $paginationParams = array_filter([
            'filter' => $filter,
            'search' => $searchTerm,
            'date' => $dateFilter !== 'all' ? $dateFilter : '',
            'type' => $typeFilter !== 'all' ? $typeFilter : '',
            'sort' => $sort,
        ], static function (string $value): bool {
            return $value !== '';
        });

        $this->renderOnly('doctor/lich-hen', [
            'lichhen_list' => $this->lichHenModel->findForDoctor(
                $id_bacsi,
                $filter,
                $searchTerm,
                $dateFilter,
                $typeFilter,
                $sort,
                $perPage,
                ($currentPage - 1) * $perPage
            ),
            'appointment_summary' => $this->lichHenModel->getDoctorAppointmentSummary($id_bacsi),
            'filter' => $filter,
            'search_term' => $searchTerm,
            'date_filter' => $dateFilter,
            'type_filter' => $typeFilter,
            'sort_order' => $sort,
            'total_filtered' => $totalFiltered,
            'current_page' => $currentPage,
            'page_count' => $pageCount,
            'range_start' => $totalFiltered > 0 ? (($currentPage - 1) * $perPage) + 1 : 0,
            'range_end' => min($currentPage * $perPage, $totalFiltered),
            'pagination_params' => $paginationParams,
            'csrf_token' => medbookCsrfToken(),
        ]);
    }

    // Kê đơn thuốc
    public function keDon(): void
    {
        $this->requireDoctor();
        $userId     = (int)$_SESSION['user_id'];
        $bs         = $this->bacSiModel->getOrCreate($userId);
        $id_bacsi   = (int)$bs['id'];
        $id_lichhen = filter_var($this->get('lichhen'), FILTER_VALIDATE_INT);

        if (!$id_lichhen || $id_lichhen <= 0) {
            $this->redirect('/CN/bacsi/lich-hen.php');
        }

        $lh = $this->lichHenModel->findById($id_lichhen);
        if (!$lh || (int)$lh['bacsi_id'] !== $id_bacsi) {
            $this->redirect('/CN/bacsi/lich-hen.php');
        }

        $hoso = $this->hoSoModel->findByLichHen($id_lichhen);
        $msg = isset($_GET['msg']) && $_GET['msg'] === 'hoan_thanh'
            ? 'Lịch khám đã hoàn thành. Bạn có thể hoàn thiện hồ sơ bệnh án.'
            : '';
        $msg_type = $msg !== '' ? 'success' : '';
        $formErrors = [];
        $noPrescription = false;
        $formData = [
            'chan_doan' => (string)($hoso['chan_doan'] ?? ''),
            'loi_khuyen' => (string)($hoso['loi_khuyen'] ?? ''),
            'ket_qua' => (string)($hoso['ket_qua_xet_nghiem'] ?? ''),
            'tai_kham' => (string)($hoso['tai_kham_sau'] ?? ''),
            'thuoc' => [],
        ];
        $savedMedicines = json_decode((string)($hoso['don_thuoc'] ?? ''), true);
        if (is_array($savedMedicines)) {
            foreach ($savedMedicines as $medicine) {
                if (!is_array($medicine)) continue;
                $formData['thuoc'][] = [
                    'ten' => (string)($medicine['ten'] ?? ''),
                    'lieu' => (string)($medicine['lieu'] ?? ''),
                    'ngay' => (string)($medicine['ngay'] ?? ''),
                    'ghi_chu' => (string)($medicine['ghi_chu'] ?? ''),
                ];
            }
        }

        if ($this->isPost()) {
            if (!medbookCsrfVerify()) {
                $msg = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
                $msg_type = 'danger';
            } else {
                $readText = static function (string $key): string {
                    $value = $_POST[$key] ?? '';
                    return is_string($value) ? trim($value) : '';
                };
                $formData['chan_doan'] = $readText('chan_doan');
                $formData['loi_khuyen'] = $readText('loi_khuyen');
                $formData['ket_qua'] = $readText('ket_qua');
                $formData['tai_kham'] = $readText('tai_kham');
                $noPrescription = isset($_POST['khong_ke_don']) && $_POST['khong_ke_don'] === '1';

                $diagnosisLength = function_exists('mb_strlen')
                    ? mb_strlen($formData['chan_doan'], 'UTF-8')
                    : strlen($formData['chan_doan']);
                if ($formData['chan_doan'] === '') {
                    $formErrors['chan_doan'] = 'Vui lòng nhập chẩn đoán.';
                } elseif ($diagnosisLength > 2000) {
                    $formErrors['chan_doan'] = 'Chẩn đoán không được vượt quá 2.000 ký tự.';
                }
                foreach (['loi_khuyen' => 'Lời khuyên', 'ket_qua' => 'Kết quả xét nghiệm'] as $field => $label) {
                    $textLength = function_exists('mb_strlen')
                        ? mb_strlen($formData[$field], 'UTF-8')
                        : strlen($formData[$field]);
                    if ($textLength > 10000) {
                        $formErrors[$field] = $label . ' không được vượt quá 10.000 ký tự.';
                    }
                }

                $followUpDays = null;
                if ($formData['tai_kham'] !== '') {
                    $followUpDays = filter_var($formData['tai_kham'], FILTER_VALIDATE_INT);
                    if ($followUpDays === false || $followUpDays < 0 || $followUpDays > 365) {
                        $formErrors['tai_kham'] = 'Nhập số ngày từ 0 đến 365.';
                    }
                }

                $medicines = [];
                if (!$noPrescription) {
                    $medicineFields = [
                        'ten' => $_POST['thuoc_ten'] ?? [],
                        'lieu' => $_POST['thuoc_lieu'] ?? [],
                        'ngay' => $_POST['thuoc_ngay'] ?? [],
                        'ghi_chu' => $_POST['thuoc_ghichu'] ?? [],
                    ];
                    foreach ($medicineFields as $field => $values) {
                        if (!is_array($values)) $medicineFields[$field] = [];
                    }
                    $rowCount = max(
                        count($medicineFields['ten']),
                        count($medicineFields['lieu']),
                        count($medicineFields['ngay']),
                        count($medicineFields['ghi_chu'])
                    );
                    if ($rowCount > 20) {
                        $formErrors['thuoc_tong'] = 'Mỗi đơn thuốc tối đa 20 dòng.';
                    }
                    $seenMedicineNames = [];
                    $displayMedicines = [];
                    for ($index = 0; $index < min($rowCount, 20); $index++) {
                        $row = [];
                        foreach ($medicineFields as $field => $values) {
                            $value = $values[$index] ?? '';
                            $row[$field] = is_string($value) ? trim($value) : '';
                        }
                        $displayMedicines[$index] = $row;
                        if ($row['ten'] === '' && $row['lieu'] === '' && $row['ngay'] === '' && $row['ghi_chu'] === '') {
                            continue;
                        }

                        if ($row['ten'] === '') $formErrors['thuoc_ten'][$index] = 'Nhập tên thuốc.';
                        if ($row['lieu'] === '') $formErrors['thuoc_lieu'][$index] = 'Nhập liều dùng.';
                        $days = $row['ngay'] === '' ? false : filter_var($row['ngay'], FILTER_VALIDATE_INT);
                        if ($days === false || $days < 1 || $days > 30) {
                            $formErrors['thuoc_ngay'][$index] = 'Số ngày phải từ 1 đến 30.';
                        }
                        foreach (['ten' => 255, 'lieu' => 255, 'ghi_chu' => 1000] as $field => $maxLength) {
                            $textLength = function_exists('mb_strlen')
                                ? mb_strlen($row[$field], 'UTF-8')
                                : strlen($row[$field]);
                            if ($textLength > $maxLength) {
                                $errorField = $field === 'ghi_chu' ? 'thuoc_ghichu' : 'thuoc_' . $field;
                                $formErrors[$errorField][$index] = 'Nội dung quá dài.';
                            }
                        }

                        if ($row['ten'] !== '') {
                            $normalizedName = function_exists('mb_strtolower')
                                ? mb_strtolower($row['ten'], 'UTF-8')
                                : strtolower($row['ten']);
                            if (isset($seenMedicineNames[$normalizedName])) {
                                $formErrors['thuoc_ten'][$index] = 'Tên thuốc bị trùng trong đơn.';
                                $formErrors['thuoc_ten'][$seenMedicineNames[$normalizedName]] = 'Tên thuốc bị trùng trong đơn.';
                            } else {
                                $seenMedicineNames[$normalizedName] = $index;
                            }
                        }
                        $medicines[] = [
                            'ten' => $row['ten'],
                            'lieu' => $row['lieu'],
                            'ngay' => $row['ngay'],
                            'ghi_chu' => $row['ghi_chu'],
                        ];
                    }
                    $formData['thuoc'] = $displayMedicines;
                } else {
                    $formData['thuoc'] = [];
                }

                if (!$formErrors) {
                    try {
                        $this->hoSoModel->saveOrUpdate($id_lichhen, (int)$lh['id_benhnhan'], $id_bacsi, [
                            'chan_doan' => $formData['chan_doan'],
                            'loi_khuyen' => $formData['loi_khuyen'],
                            'ket_qua' => $formData['ket_qua'],
                            'tai_kham' => $followUpDays,
                            'thuoc' => $medicines,
                        ]);
                        if ($lh['trangthai'] === 'da_xac_nhan'
                            && !$this->lichHenModel->completeForDoctor($id_lichhen, $id_bacsi)) {
                            throw new RuntimeException('Lịch hẹn không còn ở trạng thái có thể hoàn thành.');
                        }
                        $this->redirect('/CN/bacsi/lich-hen.php?msg=don_ok');
                    } catch (RuntimeException $error) {
                        error_log($error->getMessage());
                        $msg = 'Không thể lưu đơn thuốc lúc này. Vui lòng thử lại.';
                        $msg_type = 'danger';
                    }
                } else {
                    $msg = 'Vui lòng kiểm tra các trường được đánh dấu.';
                    $msg_type = 'danger';
                }
            }
        }

        $this->renderOnly('doctor/ke-don', [
            'lh' => $lh,
            'hoso' => $hoso,
            'thuoc_data' => $formData['thuoc'],
            'form_data' => $formData,
            'form_errors' => $formErrors,
            'no_prescription' => $noPrescription,
            'recent_records' => $this->hoSoModel->findRecentForPatientAndDoctor(
                (int)$lh['id_benhnhan'],
                $id_bacsi,
                $id_lichhen
            ),
            'csrf_token' => medbookCsrfToken(),
            'msg' => $msg,
            'msg_type' => $msg_type,
        ]);
    }

    // Khung giờ làm việc
    public function khungGio(): void
    {
        $this->requireDoctor();
        $bs       = $this->bacSiModel->getOrCreate((int)$_SESSION['user_id']);
        $id_bacsi = (int)$bs['id'];
        $msg = '';
        $msg_type = '';
        $form_schedule = [
            'thu' => '2',
            'gio_bat_dau' => '08:00',
            'gio_ket_thuc' => '11:30',
            'loai' => 'tai_phong',
            'so_slot' => 10,
        ];
        $editValue = $this->isPost()
            ? ($_POST['id_khunggio'] ?? '')
            : ($_GET['sua'] ?? '');
        $requestedEditId = is_string($editValue) && ctype_digit($editValue) && (int)$editValue > 0
            ? (int)$editValue
            : 0;
        $editingSchedule = $requestedEditId > 0
            ? $this->bacSiModel->findKhungGio($requestedEditId, $id_bacsi)
            : null;

        $xoaValue = $_GET['xoa'] ?? null;
        $xoa = is_string($xoaValue) && is_numeric($xoaValue) ? (int)$xoaValue : 0;
        if ($xoa > 0) {
            $this->bacSiModel->deleteKhungGio($xoa, $id_bacsi);
            $this->redirect('/CN/bacsi/khung-gio.php?msg=xoa_ok');
        }

        if ($requestedEditId > 0) {
            if (!$editingSchedule) {
                $msg = 'Không tìm thấy khung giờ cần sửa.';
                $msg_type = 'danger';
            } else {
                $form_schedule = [
                    'thu' => $editingSchedule['thu_trong_tuan'],
                    'gio_bat_dau' => substr($editingSchedule['gio_bat_dau'], 0, 5),
                    'gio_ket_thuc' => substr($editingSchedule['gio_ket_thuc'], 0, 5),
                    'loai' => $editingSchedule['loai'],
                    'so_slot' => (int)$editingSchedule['so_slot'],
                ];
            }
        }

        if ($this->isPost()) {
            $postString = static function (string $key): string {
                return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
            };
            $thu = $postString('thu');
            $start = $postString('gio_bat_dau');
            $end = $postString('gio_ket_thuc');
            $loai = $postString('loai');
            $slotValue = $_POST['so_slot'] ?? null;
            $slots = is_string($slotValue) && is_numeric($slotValue) ? (int)$slotValue : 0;
            $form_schedule = [
                'thu' => $thu,
                'gio_bat_dau' => $start,
                'gio_ket_thuc' => $end,
                'loai' => $loai,
                'so_slot' => $slots,
            ];
            $validWeekdays = ['2', '3', '4', '5', '6', '7', 'CN'];
            $validTime = '/^(?:[01]\d|2[0-3]):[0-5]\d$/';

            if ($requestedEditId > 0 && !$editingSchedule) {
                $msg = 'Bạn không có quyền sửa khung giờ này.';
                $msg_type = 'danger';
            } elseif (
                !in_array($thu, $validWeekdays, true)
                || !preg_match($validTime, $start)
                || !preg_match($validTime, $end)
                || $start >= $end
                || (strtotime('1970-01-01 ' . $end) - strtotime('1970-01-01 ' . $start)) < 3600
                || !in_array($loai, ['tai_phong', 'truc_tuyen'], true)
                || $slots < 1
                || $slots > 50
            ) {
                $msg = 'Thông tin ca khám không hợp lệ. Ca khám phải dài ít nhất 1 tiếng và có ngày, giờ, số lượt hợp lệ.';
                $msg_type = 'danger';
            } else {
                try {
                    $startTime = $start . ':00';
                    $endTime = $end . ':00';
                    if ($this->bacSiModel->hasKhungGioOverlap(
                        $id_bacsi,
                        $thu,
                        $startTime,
                        $endTime,
                        $requestedEditId
                    )) {
                        $msg = 'Ca giờ này bị trùng với ca đã có trong ngày. Vui lòng chọn khung giờ không chồng lấn.';
                        $msg_type = 'danger';
                    } else {
                        $data = [
                            'thu' => $thu,
                            'gio_bat_dau' => $startTime,
                            'gio_ket_thuc' => $endTime,
                            'loai' => $loai,
                            'so_slot' => $slots,
                        ];
                        if ($requestedEditId > 0) {
                            $this->bacSiModel->updateKhungGio($requestedEditId, $id_bacsi, $data);
                            $this->redirect('/CN/bacsi/khung-gio.php?msg=sua_ok');
                        }
                        $this->bacSiModel->addKhungGio($id_bacsi, $data);
                        $msg = 'Đã thêm khung giờ thành công!';
                        $msg_type = 'success';
                    }
                } catch (RuntimeException $exception) {
                    $msg = 'Không thể lưu khung giờ. Vui lòng thử lại.';
                    $msg_type = 'danger';
                }
            }
        }

        $scheduleRows = $this->bacSiModel->getAllKhungGio($id_bacsi);
        $thuMap = ['2'=>'Thứ 2','3'=>'Thứ 3','4'=>'Thứ 4','5'=>'Thứ 5','6'=>'Thứ 6','7'=>'Thứ 7','CN'=>'Chủ nhật'];
        $weekdayShortMap = ['2'=>'Thứ 2','3'=>'Thứ 3','4'=>'Thứ 4','5'=>'Thứ 5','6'=>'Thứ 6','7'=>'Thứ 7','CN'=>'CN'];
        $weeklySchedule = array_fill_keys(array_keys($thuMap), []);
        $configuredDays = [];
        $maxSlots = 0;
        foreach ($scheduleRows as $scheduleRow) {
            if (isset($weeklySchedule[$scheduleRow['thu_trong_tuan']])) {
                $weeklySchedule[$scheduleRow['thu_trong_tuan']][] = $scheduleRow;
                $configuredDays[$scheduleRow['thu_trong_tuan']] = true;
            }
            $maxSlots = max($maxSlots, (int)$scheduleRow['so_slot']);
        }

        $this->renderOnly('doctor/khung-gio', [
            'msg' => $msg,
            'msg_type' => $msg_type,
            'form_schedule' => $form_schedule,
            'requested_edit_id' => $requestedEditId,
            'editing_schedule' => $editingSchedule,
            'schedule_rows' => $scheduleRows,
            'weekly_schedule' => $weeklySchedule,
            'thu_map' => $thuMap,
            'weekday_short_map' => $weekdayShortMap,
            'schedule_summary' => [
                'total' => count($scheduleRows),
                'days' => count($configuredDays),
                'max_slots' => $maxSlots,
            ],
        ]);
    }

    // Hồ sơ chuyên môn
    public function hoSo(): void
    {
        $this->requireDoctor();
        $userId = (int)$_SESSION['user_id'];
        $bs     = $this->bacSiModel->getOrCreate($userId);
        $id_bacsi = (int)$bs['id'];
        $ck_list  = $this->chuyenKhoaModel->getActive();
        $msg = ''; $msg_type = '';

        if ($this->isPost()) {
            try {
                $this->bacSiModel->updateProfile($id_bacsi, [
                    'hoc_vi'        => $this->post('hoc_vi'),
                    'id_chuyenkhoa' => (int)$this->post('id_chuyenkhoa', '0'),
                    'noi_cong_tac'  => $this->post('noi_cong_tac'),
                    'kinh_nghiem'   => (int)$this->post('kinh_nghiem', '0'),
                    'gia_kham'      => (float)$this->post('gia_kham', '0'),
                    'mo_ta'         => $this->post('mo_ta'),
                ]);
                $msg = 'Cập nhật hồ sơ thành công! Admin sẽ xem xét xác thực.';
                $msg_type = 'success';
                $bs = $this->bacSiModel->getOrCreate($userId);
            } catch (RuntimeException $error) {
                error_log($error->getMessage());
                $msg = 'Lỗi: Không thể cập nhật hồ sơ lúc này.';
                $msg_type = 'danger';
            }
        }

        $specialtyName = 'Chưa chọn chuyên khoa';
        foreach ($ck_list as $specialty) {
            if ((int)$specialty['id'] === (int)$bs['id_chuyenkhoa']) {
                $specialtyName = $specialty['ten'];
                break;
            }
        }

        $this->renderOnly('doctor/ho-so', [
            'bacsi' => $bs,
            'fullname' => $_SESSION['fullname'] ?? 'Bác sĩ',
            'chuyenkhoa_options' => $ck_list,
            'specialty_name' => $specialtyName,
            'msg' => $msg,
            'msg_type' => $msg_type,
        ]);
    }
}
