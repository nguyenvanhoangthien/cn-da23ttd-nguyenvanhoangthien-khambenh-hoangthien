<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/BacSiModel.php';
require_once __DIR__ . '/../models/LichHenModel.php';
require_once __DIR__ . '/../models/ThanhToanModel.php';
require_once __DIR__ . '/../models/ChuyenKhoaModel.php';
require_once __DIR__ . '/../../admin/includes/pagination.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/payment-config.php';

class AdminController extends Controller
{
    private UserModel       $userModel;
    private BacSiModel      $bacSiModel;
    private LichHenModel    $lichHenModel;
    private ThanhToanModel  $thanhToanModel;
    private ChuyenKhoaModel $chuyenKhoaModel;

    public function __construct()
    {
        $this->requireAdmin();
        $this->userModel       = new UserModel();
        $this->bacSiModel      = new BacSiModel();
        $this->lichHenModel    = new LichHenModel();
        $this->thanhToanModel  = new ThanhToanModel();
        $this->chuyenKhoaModel = new ChuyenKhoaModel();
    }

    // Dashboard
    public function dashboard(): void
    {
        $this->requireAdmin();
        $thang = (int)date('m');
        $nam   = (int)date('Y');
        $doctorSummary = $this->bacSiModel->getAdminSummary();
        $tong_bacsi = (int)$doctorSummary['total'];
        $cho_xac_thuc = (int)$doctorSummary['pending'];
        $tong_benhnhan = $this->userModel->countByRole('benhnhan');
        $tong_lichhen  = $this->lichHenModel->countTotal();
        $lichhen_hom_nay = $this->lichHenModel->countToday();
        $doanh_thu_thang = $this->thanhToanModel->getMonthRevenue($thang, $nam);
        $cho_xac_nhan_thanh_toan = $this->thanhToanModel->countPending();
        $pending_bs  = $this->bacSiModel->getPendingForDashboard(3);
        $recent_lh   = $this->lichHenModel->getRecent(8);

        $this->renderAdmin('admin/dashboard', [
            'tong_bacsi'      => $tong_bacsi,
            'cho_xac_thuc'    => $cho_xac_thuc,
            'tong_benhnhan'   => $tong_benhnhan,
            'tong_lichhen' => $tong_lichhen,
            'lichhen_hom_nay' => $lichhen_hom_nay,
            'doanh_thu_thang' => $doanh_thu_thang,
            'cho_xac_nhan_thanh_toan' => $cho_xac_nhan_thanh_toan,
            'pending_bs'      => $pending_bs,
            'recent_lh'       => $recent_lh,
        ]);
    }

    // Quản lý bác sĩ
    public function bacSi(): void
    {
        $this->requireAdmin();
        $filter = $this->queryString('filter', 'all');
        if (!in_array($filter, ['all', 'cho_duyet', 'da_xac_thuc'], true)) {
            $filter = 'all';
        }

        // Xác thực / từ chối
        $xac_thuc = $this->queryInt('xac_thuc');
        if ($xac_thuc > 0) {
            $this->bacSiModel->setVerification($xac_thuc, 'da_xac_thuc');
            $this->redirect('/CN/admin/bacsi.php?msg=xac_thuc_ok');
        }
        $tu_choi = $this->queryInt('tu_choi');
        if ($tu_choi > 0) {
            $this->bacSiModel->setVerification($tu_choi, 'tu_choi');
            $this->redirect('/CN/admin/bacsi.php?msg=tu_choi_ok');
        }
        $toggle = $this->queryInt('toggle_status');
        if ($toggle > 0) {
            $this->userModel->toggleStatus($toggle, 'bacsi');
            $this->redirect('/CN/admin/bacsi.php');
        }

        $search = trim($this->queryString('search'));
        $specialty_filter = $this->queryInt('specialty');
        $account_filter = $this->queryString('account');
        if (!in_array($account_filter, ['', 'hoatdong', 'khoa'], true)) {
            $account_filter = '';
        }
        $doctor_summary = $this->bacSiModel->getAdminSummary();
        $bacsi_count = $this->bacSiModel->countAdminList(
            $filter,
            $search,
            $specialty_filter,
            $account_filter
        );
        $bacsi_pagination = medbookAdminPaginationState($bacsi_count, $_GET['page'] ?? 1);
        $bacsi_list = $this->bacSiModel->getAdminList(
            $filter,
            $search,
            $specialty_filter,
            $account_filter,
            $bacsi_pagination['per_page'],
            $bacsi_pagination['offset']
        );

        $this->renderAdmin('admin/bac-si', [
            'bacsi_list' => $bacsi_list,
            'chuyenkhoa_list' => $this->chuyenKhoaModel->getActive(),
            'doctor_summary' => $doctor_summary,
            'bacsi_count' => $bacsi_count,
            'bacsi_pagination' => $bacsi_pagination,
            'filter' => $filter,
            'search' => $search,
            'specialty_filter' => $specialty_filter,
            'account_filter' => $account_filter,
        ]);
    }

    // Quản lý bệnh nhân
    public function benhNhan(): void
    {
        $this->requireAdmin();
        $toggle = $this->queryInt('toggle');
        if ($toggle > 0) {
            $this->userModel->toggleStatus($toggle, 'benhnhan');
            $this->redirect('/CN/admin/benh-nhan.php');
        }

        $search = trim($this->queryString('search'));
        $status_filter = $this->queryString('status');
        if (!in_array($status_filter, ['', 'hoatdong', 'khoa'], true)) {
            $status_filter = '';
        }
        $patient_count = $this->userModel->countAdminPatients($search, $status_filter);
        $patient_pagination = medbookAdminPaginationState($patient_count, $_GET['page'] ?? 1);
        $list = $this->userModel->getAdminPatients(
            $search,
            $status_filter,
            $patient_pagination['per_page'],
            $patient_pagination['offset']
        );
        $patient_summary = $this->userModel->getAdminPatientSummary();

        $this->renderAdmin('admin/benh-nhan', [
            'list' => $list,
            'patient_count' => $patient_count,
            'patient_pagination' => $patient_pagination,
            'patient_summary' => $patient_summary,
            'search' => $search,
            'status_filter' => $status_filter,
        ]);
    }

    // Quản lý chuyên khoa
    public function chuyenKhoa(): void
    {
        $this->requireAdmin();
        $iconOptions = [
            'fa-stethoscope', 'fa-heart-pulse', 'fa-baby', 'fa-heart', 'fa-hand-dots',
            'fa-brain', 'fa-tooth', 'fa-venus', 'fa-bone', 'fa-eye', 'fa-ear-listen',
            'fa-user-doctor', 'fa-lungs', 'fa-spa', 'fa-briefcase-medical', 'fa-pills',
        ];
        $search = mb_substr(trim($this->queryString('search')), 0, 100, 'UTF-8');
        $statusFilter = $this->queryString('status', 'all');
        if (!in_array($statusFilter, ['all', 'active', 'hidden'], true)) {
            $statusFilter = 'all';
        }
        $sort = $this->queryString('sort', 'name');
        if (!in_array($sort, ['name', 'doctors'], true)) {
            $sort = 'name';
        }
        if ($this->isPost()) {
            $search = mb_substr(trim($this->postString('return_search')), 0, 100, 'UTF-8');
            $postedStatus = $this->postString('return_status');
            $postedSort = $this->postString('return_sort');
            $statusFilter = in_array($postedStatus, ['all', 'active', 'hidden'], true) ? $postedStatus : 'all';
            $sort = in_array($postedSort, ['name', 'doctors'], true) ? $postedSort : 'name';
        }
        $notice = '';
        $noticeType = '';
        $showModal = false;
        $showImpactConfirmation = false;
        $impactConfirmationMessage = '';
        $formErrors = [];
        $editId = 0;
        $originalStatus = 1;
        $editDoctorCount = 0;
        $formData = [
            'ten' => '',
            'mota' => '',
            'icon' => 'fa-stethoscope',
            'benh_thuong_gap' => '',
            'khi_nao_nen_kham' => '',
            'dich_vu' => '',
            'trangthai' => 1,
        ];

        if ($this->isPost()) {
            $returnSearch = mb_substr(trim($this->postString('return_search')), 0, 100, 'UTF-8');
            $returnStatus = $this->postString('return_status');
            $returnSort = $this->postString('return_sort');
            $returnPage = max(1, $this->postInt('return_page'));
            if (!in_array($returnStatus, ['all', 'active', 'hidden'], true)) {
                $returnStatus = 'all';
            }
            if (!in_array($returnSort, ['name', 'doctors'], true)) {
                $returnSort = 'name';
            }

            if (!medbookCsrfVerify()) {
                $notice = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
                $noticeType = 'danger';
                if ($this->postString('action') === 'save') {
                    $editId = $this->postInt('edit_id');
                    $formData = [
                        'ten' => trim($this->postString('ten')),
                        'mota' => trim($this->postString('mota')),
                        'icon' => $this->postString('icon'),
                        'benh_thuong_gap' => trim($this->postString('benh_thuong_gap')),
                        'khi_nao_nen_kham' => trim($this->postString('khi_nao_nen_kham')),
                        'dich_vu' => trim($this->postString('dich_vu')),
                        'trangthai' => $this->postString('trangthai') === '0' ? 0 : 1,
                    ];
                    $formErrors['_form'] = $notice;
                    $showModal = true;
                }
            } elseif ($this->postString('action') === 'toggle') {
                try {
                    $id = $this->postInt('specialty_id');
                    $targetStatus = $this->postInt('target_status');
                    $specialty = $id > 0 ? $this->chuyenKhoaModel->findById($id) : null;
                    if (!$specialty || !in_array($targetStatus, [0, 1], true)) {
                        $notice = 'Không tìm thấy chuyên khoa cần cập nhật.';
                        $noticeType = 'danger';
                    } else {
                        $doctorCount = $this->chuyenKhoaModel->countDoctors($id);
                        if ($targetStatus === 0 && $doctorCount > 0 && $this->postString('confirm_impact') !== '1') {
                            $notice = 'Cần xác nhận ảnh hưởng đến ' . $doctorCount . ' bác sĩ trước khi ẩn chuyên khoa.';
                            $noticeType = 'danger';
                        } else {
                            $this->chuyenKhoaModel->setStatus($id, $targetStatus);
                            $this->redirect('/CN/admin/chuyenkhoa.php?' . http_build_query([
                                'notice' => $targetStatus === 1 ? 'shown' : 'hidden',
                                'search' => $returnSearch,
                                'status' => $returnStatus,
                                'sort' => $returnSort,
                                'page' => $returnPage,
                            ]));
                        }
                    }
                } catch (RuntimeException $exception) {
                    error_log('AdminController::chuyenKhoa toggle failed: ' . $exception->getMessage());
                    $notice = 'Không thể cập nhật trạng thái chuyên khoa. Vui lòng thử lại.';
                    $noticeType = 'danger';
                }
            } elseif ($this->postString('action') === 'save') {
                $editId = $this->postInt('edit_id');
                $formData = [
                    'ten' => trim($this->postString('ten')),
                    'mota' => trim($this->postString('mota')),
                    'icon' => $this->postString('icon'),
                    'benh_thuong_gap' => trim($this->postString('benh_thuong_gap')),
                    'khi_nao_nen_kham' => trim($this->postString('khi_nao_nen_kham')),
                    'dich_vu' => trim($this->postString('dich_vu')),
                    'trangthai' => $this->postString('trangthai') === '0' ? 0 : 1,
                ];
                $showModal = true;

                $existingSpecialty = null;
                if ($editId > 0) {
                    try {
                        $existingSpecialty = $this->chuyenKhoaModel->findById($editId);
                        if (!$existingSpecialty) {
                            $formErrors['_form'] = 'Không tìm thấy chuyên khoa cần chỉnh sửa.';
                        } else {
                            $originalStatus = (int)($existingSpecialty['trangthai'] ?? 1);
                            $editDoctorCount = $this->chuyenKhoaModel->countDoctors($editId);
                        }
                    } catch (RuntimeException $exception) {
                        error_log('AdminController::chuyenKhoa lookup failed: ' . $exception->getMessage());
                        $formErrors['_form'] = 'Không thể tải chuyên khoa cần chỉnh sửa.';
                    }
                }
                if (
                    $existingSpecialty
                    && $originalStatus === 1
                    && $formData['trangthai'] === 0
                    && $editDoctorCount > 0
                    && $this->postString('confirm_impact') !== '1'
                ) {
                    $formErrors['trangthai'] = 'Cần xác nhận ảnh hưởng đến ' . $editDoctorCount . ' bác sĩ trước khi ẩn.';
                    $showImpactConfirmation = true;
                    $impactConfirmationMessage = 'Ẩn chuyên khoa này sẽ ảnh hưởng đến ' . $editDoctorCount
                        . ' bác sĩ. Chuyên khoa sẽ không còn hiển thị trong danh sách đặt khám.';
                }
                if ($formData['ten'] === '') {
                    $formErrors['ten'] = 'Vui lòng nhập tên chuyên khoa.';
                } elseif (mb_strlen($formData['ten'], 'UTF-8') > 100) {
                    $formErrors['ten'] = 'Tên chuyên khoa không được vượt quá 100 ký tự.';
                } else {
                    try {
                        if ($this->chuyenKhoaModel->nameExists($formData['ten'], $editId)) {
                            $formErrors['ten'] = 'Tên chuyên khoa này đã tồn tại.';
                        }
                    } catch (RuntimeException $exception) {
                        error_log('AdminController::chuyenKhoa duplicate check failed: ' . $exception->getMessage());
                        $formErrors['_form'] = 'Không thể kiểm tra tên chuyên khoa. Vui lòng thử lại.';
                    }
                }
                if (mb_strlen($formData['mota'], 'UTF-8') > 200) {
                    $formErrors['mota'] = 'Mô tả không được vượt quá 200 ký tự.';
                }
                if (!in_array($formData['icon'], $iconOptions, true)) {
                    $formErrors['icon'] = 'Vui lòng chọn một biểu tượng hợp lệ.';
                }
                if (!in_array($this->postString('trangthai'), ['0', '1'], true)) {
                    $formErrors['trangthai'] = 'Vui lòng chọn trạng thái hợp lệ.';
                }
                foreach (['benh_thuong_gap', 'khi_nao_nen_kham', 'dich_vu'] as $field) {
                    if (strlen($formData[$field]) > 60000) {
                        $formErrors[$field] = 'Nội dung quá dài. Vui lòng rút gọn.';
                    }
                }

                if (!$formErrors) {
                    try {
                        if ($editId > 0) {
                            $this->chuyenKhoaModel->update($editId, $formData);
                            $successNotice = 'updated';
                        } else {
                            $this->chuyenKhoaModel->create($formData);
                            $successNotice = 'created';
                        }
                        $this->redirect('/CN/admin/chuyenkhoa.php?' . http_build_query([
                            'notice' => $successNotice,
                            'search' => $returnSearch,
                            'status' => $returnStatus,
                            'sort' => $returnSort,
                            'page' => $returnPage,
                        ]));
                    } catch (RuntimeException $exception) {
                        error_log('AdminController::chuyenKhoa save failed: ' . $exception->getMessage());
                        $formErrors['_form'] = 'Không thể lưu chuyên khoa. Vui lòng thử lại.';
                    }
                }
                if ($formErrors) {
                    $notice = 'Vui lòng kiểm tra lại thông tin chuyên khoa.';
                    $noticeType = 'danger';
                }
            } else {
                $notice = 'Yêu cầu không hợp lệ.';
                $noticeType = 'danger';
            }
        }

        if (!$this->isPost() && $this->queryInt('edit') > 0) {
            $editId = $this->queryInt('edit');
            $editSpecialty = $this->chuyenKhoaModel->findById($editId);
            if ($editSpecialty) {
                $formData = [
                    'ten' => (string)($editSpecialty['ten'] ?? ''),
                    'mota' => (string)(!empty($editSpecialty['mota']) ? $editSpecialty['mota'] : ($editSpecialty['mo_ta'] ?? '')),
                    'icon' => (string)($editSpecialty['icon'] ?? 'fa-stethoscope'),
                    'benh_thuong_gap' => (string)($editSpecialty['benh_thuong_gap'] ?? ''),
                    'khi_nao_nen_kham' => (string)($editSpecialty['khi_nao_nen_kham'] ?? ''),
                    'dich_vu' => (string)($editSpecialty['dich_vu'] ?? ''),
                    'trangthai' => (int)($editSpecialty['trangthai'] ?? 1),
                ];
                $originalStatus = (int)($editSpecialty['trangthai'] ?? 1);
                $editDoctorCount = $this->chuyenKhoaModel->countDoctors($editId);
                if (!in_array($formData['icon'], $iconOptions, true)) {
                    $formData['icon'] = 'fa-stethoscope';
                }
                $showModal = true;
            } else {
                $notice = 'Không tìm thấy chuyên khoa cần chỉnh sửa.';
                $noticeType = 'danger';
            }
        }

        if ($notice === '') {
            $notices = [
                'created' => ['Đã thêm chuyên khoa mới.', 'success'],
                'updated' => ['Đã cập nhật chuyên khoa.', 'success'],
                'hidden' => ['Đã ẩn chuyên khoa.', 'success'],
                'shown' => ['Đã hiển thị chuyên khoa.', 'success'],
            ];
            $noticeKey = $this->queryString('notice');
            if (isset($notices[$noticeKey])) {
                [$notice, $noticeType] = $notices[$noticeKey];
            }
        }

        $specialtyCount = $this->chuyenKhoaModel->countAdminList($search, $statusFilter);
        $requestedPage = $this->isPost() ? max(1, $this->postInt('return_page')) : ($_GET['page'] ?? 1);
        $specialtyPagination = medbookAdminPaginationState($specialtyCount, $requestedPage, 10);
        $specialtyList = $this->chuyenKhoaModel->getAdminPage(
            $search,
            $statusFilter,
            $sort,
            $specialtyPagination['per_page'],
            $specialtyPagination['offset']
        );

        $this->renderAdmin('admin/chuyen-khoa', [
            'ck_list' => $specialtyList,
            'edit_id' => $editId,
            'form_data' => $formData,
            'form_errors' => $formErrors,
            'show_modal' => $showModal,
            'show_impact_confirmation' => $showImpactConfirmation,
            'impact_confirmation_message' => $impactConfirmationMessage,
            'specialty_original_status' => $originalStatus,
            'specialty_doctor_count' => $editDoctorCount,
            'msg' => $notice,
            'msg_type' => $noticeType,
            'specialty_count' => $specialtyCount,
            'specialty_pagination' => $specialtyPagination,
            'specialty_stats' => $this->chuyenKhoaModel->getAdminStats(),
            'specialty_search' => $search,
            'specialty_status_filter' => $statusFilter,
            'specialty_sort' => $sort,
            'specialty_names' => $this->chuyenKhoaModel->getNameList(),
            'specialty_icon_options' => $iconOptions,
            'csrf_token' => medbookCsrfToken(),
        ]);
    }

    // Báo cáo doanh thu
    public function doanhThu(): void
    {
        $this->requireAdmin();
        [$thang, $nam, $max_year] = $this->selectedRevenuePeriod();
        if ($this->queryString('export') === 'csv') {
            $this->exportRevenueCsv($thang, $nam);
        }

        $summary = $this->thanhToanModel->getRevenueSummary($thang, $nam);
        $previousMonth = $thang === 1 ? 12 : $thang - 1;
        $previousYear = $thang === 1 ? $nam - 1 : $nam;
        $previousRevenue = $this->thanhToanModel->getMonthRevenue($previousMonth, $previousYear);
        $daily = $this->thanhToanModel->getDailyData($thang, $nam);
        $chartLabels = $dailyRevenue = $dailyCounts = [];
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $thang, $nam);
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $chartLabels[] = $day . '/' . $thang;
            $dailyRevenue[] = (float)($daily[$day]['amount'] ?? 0);
            $dailyCounts[] = (int)($daily[$day]['count'] ?? 0);
        }

        $specialtyRevenue = $this->thanhToanModel->getRevenueBySpecialty($thang, $nam);
        $topDoctors = $this->thanhToanModel->getTopDoctorRevenue($thang, $nam);
        $this->renderAdmin('admin/doanh-thu', [
            'thang' => $thang,
            'nam' => $nam,
            'max_year' => $max_year,
            'summary' => $summary,
            'previous_revenue' => $previousRevenue,
            'daily_labels' => $chartLabels,
            'daily_revenue' => $dailyRevenue,
            'daily_counts' => $dailyCounts,
            'specialty_revenue' => $specialtyRevenue,
            'top_doctors' => $topDoctors,
        ]);
    }

    // Quản lý giao dịch
    public function thanhToan(): void
    {
        $this->requireAdmin();
        $this->thanhToanModel->expireSandboxPendingTransactions();
        $actionError = '';
        [$thang, $nam, $max_year] = $this->selectedRevenuePeriod();
        $historySearch = $this->queryString('search');
        $historyStatus = $this->queryString('trang_thai', 'all');
        $historyMethod = $this->queryString('phuong_thuc', 'all');
        $sort = $this->queryString('sort', 'newest');
        if (!in_array($sort, ['newest', 'oldest'], true)) {
            $sort = 'newest';
        }
        if (!in_array($historyStatus, ['all', 'cho_xu_ly', 'thanh_cong', 'that_bai', 'het_han', 'cho_hoan_tien', 'hoan_tien'], true)) {
            $historyStatus = 'all';
        }
        if (!in_array($historyMethod, ['all', 'qr', 'vnpay'], true)) {
            $historyMethod = 'all';
        }
        $paymentReturnUrl = medbookUrl('admin/thanh-toan.php') . '?' . http_build_query([
            'tab' => 'pending',
            'thang' => $thang,
            'nam' => $nam,
            'search' => $historySearch,
            'trang_thai' => $historyStatus,
            'phuong_thuc' => $historyMethod,
            'sort' => $sort,
        ]);

        if ($this->isPost()) {
            if (!medbookCsrfVerify()) {
                $actionError = 'Phiên quản trị không hợp lệ. Vui lòng tải lại trang.';
            } else {
                $paymentId = $this->postInt('payment_id');
                $adminId = (int)$_SESSION['user_id'];
                if (isset($_POST['xac_nhan'])) {
                    try {
                        $reference = $this->postString('ma_giao_dich_ngan_hang');
                        if ($reference === '') {
                            $actionError = 'Vui lòng nhập mã giao dịch ngân hàng thực tế.';
                        } elseif ($paymentId > 0
                            && $this->thanhToanModel->confirm($paymentId, $adminId, $reference) !== null) {
                            $this->redirect($paymentReturnUrl . '&ok=1');
                        } else {
                            $actionError = 'Giao dịch không còn chờ xác nhận hoặc không hợp lệ.';
                        }
                    } catch (BookingConflictException $exception) {
                        $actionError = $exception->getMessage();
                    } catch (RuntimeException $exception) {
                        error_log($exception->getMessage());
                        $actionError = 'Không thể xác nhận thanh toán. Vui lòng thử lại.';
                    }
                } elseif (isset($_POST['tu_choi'])) {
                    try {
                        $reason = $this->postString('ly_do_tu_choi');
                        if ($reason === '') {
                            $actionError = 'Vui lòng nhập lý do từ chối.';
                        } elseif ($paymentId > 0 && $this->thanhToanModel->reject($paymentId, $adminId, $reason)) {
                            $this->redirect($paymentReturnUrl . '&from_reject=1');
                        } else {
                            $actionError = 'Giao dịch không còn chờ xác nhận hoặc không hợp lệ.';
                        }
                    } catch (RuntimeException $exception) {
                        error_log($exception->getMessage());
                        $actionError = 'Không thể từ chối giao dịch. Vui lòng thử lại.';
                    }
                } elseif (isset($_POST['xac_nhan_hoan_tien'])) {
                    try {
                        $refundId = filter_var($_POST['refund_id'] ?? null, FILTER_VALIDATE_INT);
                        $reference = $this->postString('ma_giao_dich_hoan');
                        if (!$refundId || $refundId < 1) {
                            $actionError = 'Yêu cầu hoàn tiền không hợp lệ.';
                        } elseif ($reference === '') {
                            $actionError = 'Vui lòng nhập mã giao dịch hoàn tiền.';
                        } elseif ($this->thanhToanModel->confirmRefund(
                            (int)$refundId,
                            $adminId,
                            $reference
                        )) {
                            $historyReturnUrl = medbookUrl('admin/thanh-toan.php') . '?' . http_build_query([
                                'tab' => 'history',
                                'thang' => $thang,
                                'nam' => $nam,
                                'search' => $historySearch,
                                'trang_thai' => $historyStatus,
                                'phuong_thuc' => $historyMethod,
                                'sort' => $sort,
                                'refund_ok' => 1,
                            ]);
                            $this->redirect($historyReturnUrl);
                        } else {
                            $actionError = 'Yêu cầu hoàn tiền không còn chờ xử lý.';
                        }
                    } catch (RuntimeException $exception) {
                        error_log($exception->getMessage());
                        $actionError = 'Không thể xác nhận hoàn tiền. Vui lòng kiểm tra mã giao dịch và thử lại.';
                    }
                }
            }
        }

        $activeTab = $this->queryString('tab', 'pending');
        if (!in_array($activeTab, ['pending', 'history'], true)) {
            $activeTab = 'pending';
        }

        $pendingTotal = $this->thanhToanModel->countPendingFiltered(
            $thang,
            $nam,
            $historySearch,
            $historyMethod
        );
        $historyTotal = $this->thanhToanModel->countHistoryFiltered(
            $thang,
            $nam,
            $historySearch,
            $historyStatus,
            $historyMethod
        );
        $pendingPagination = medbookAdminPaginationState($pendingTotal, $_GET['pending_page'] ?? 1);
        $historyPagination = medbookAdminPaginationState($historyTotal, $_GET['history_page'] ?? 1);
        $pendingPayments = $this->thanhToanModel->getPendingFilteredPage(
            $thang,
            $nam,
            $pendingPagination['per_page'],
            $pendingPagination['offset'],
            $historySearch,
            $historyMethod,
            $sort
        );
        $historyPayments = $this->thanhToanModel->getHistoryPageFiltered(
            $thang,
            $nam,
            $historyPagination['per_page'],
            $historyPagination['offset'],
            $historySearch,
            $historyStatus,
            $historyMethod,
            $sort
        );

        $sandboxQueryTokens = [];
        $paymentConfig = medbookPaymentConfig();
        if ($paymentConfig['vnp_hash_secret'] !== '') {
            foreach ($pendingPayments as $pendingPayment) {
                if (($pendingPayment['moi_truong'] ?? '') !== 'thu_nghiem') {
                    continue;
                }
                $transactionReference = (string)(
                    $pendingPayment['ma_tham_chieu_cong_thanh_toan']
                    ?? $pendingPayment['ma_giao_dich']
                    ?? ''
                );
                if ($transactionReference !== '') {
                    $sandboxQueryTokens[(int)$pendingPayment['id']] = hash_hmac(
                        'sha256',
                        $transactionReference,
                        $paymentConfig['vnp_hash_secret']
                    );
                }
            }
        }

        $this->renderAdmin('admin/thanh-toan', [
            'thang' => $thang,
            'nam' => $nam,
            'max_year' => $max_year,
            'payment_stats' => $this->thanhToanModel->getPaymentDashboardStats($thang, $nam),
            'pending_total' => $pendingTotal,
            'pending_payments' => $pendingPayments,
            'pending_pagination' => $pendingPagination,
            'sandbox_query_tokens' => $sandboxQueryTokens,
            'history_total' => $historyTotal,
            'history_payments' => $historyPayments,
            'history_pagination' => $historyPagination,
            'history_search' => $historySearch,
            'history_status' => $historyStatus,
            'history_method' => $historyMethod,
            'sort_order' => $sort,
            'active_tab' => $activeTab,
            'action_error' => $actionError,
            'csrf_token' => medbookCsrfToken(),
        ]);
    }

    private function selectedRevenuePeriod(): array
    {
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');
        $maxYear = max(2030, $currentYear);
        $month = $this->queryInt('thang', $currentMonth);
        $year = $this->queryInt('nam', $currentYear);
        if ($month < 1 || $month > 12) {
            $month = $currentMonth;
        }
        if ($year < 2024 || $year > $maxYear) {
            $year = $currentYear;
        }
        return [$month, $year, $maxYear];
    }

    private function exportRevenueCsv(int $month, int $year): void
    {
        $rows = $this->thanhToanModel->getSuccessfulRevenueRows($month, $year);
        $fileName = sprintf('doanh-thu-%04d-%02d.csv', $year, $month);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: no-store, private');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new RuntimeException('Không thể tạo báo cáo CSV.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Mã lịch hẹn', 'Bệnh nhân', 'Bác sĩ', 'Chuyên khoa', 'Ngày giao dịch', 'Phương thức', 'Mã giao dịch', 'Số tiền']);
        foreach ($rows as $row) {
            fputcsv($output, [
                $this->csvText($row['ma_lichhen'] ?? ''),
                $this->csvText($row['patient_name'] ?? ''),
                $this->csvText($row['doctor_name'] ?? ''),
                $this->csvText($row['specialty'] ?? ''),
                $this->csvText($row['created_at'] ?? ''),
                $this->paymentMethodLabel((string)($row['phuong_thuc'] ?? '')),
                $this->csvText($row['transaction_reference'] ?? ''),
                (float)($row['so_tien'] ?? 0),
            ]);
        }
        fclose($output);
        exit;
    }

    private function csvText($value): string
    {
        $text = (string)$value;
        return preg_match('/^\s*[=+\-@]/', $text) ? "'" . $text : $text;
    }

    private function paymentMethodLabel(string $method): string
    {
        return [
            'qr_ngan_hang' => 'QR ngân hàng',
            'chuyen_khoan' => 'Chuyển khoản',
            'vnpay_sandbox' => 'VNPay',
            'vnpay' => 'VNPay',
            'tien_mat' => 'Tiền mặt',
            'gia_lap' => 'Thanh toán mô phỏng',
            'Hoàn tiền' => 'Hoàn tiền',
        ][$method] ?? 'Chưa ghi nhận';
    }

    // Hóa đơn
    public function invoice(): void
    {
        $this->requireAdmin();
        $id_lichhen = $this->queryInt('id');
        if ($id_lichhen <= 0) {
            $this->redirect('/CN/admin/doanh-thu.php');
        }

        $lh = $this->lichHenModel->findById($id_lichhen);
        if (!$lh) {
            $this->redirect('/CN/admin/doanh-thu.php');
        }
        $lh['ten_ck'] = $lh['ten_chuyenkhoa'] ?? '';

        $tt = $this->thanhToanModel->findByLichHen($id_lichhen, (int)$lh['id_benhnhan']);

        $this->renderOnly('admin/invoice', [
            'lh' => $lh,
            'tt' => $tt,
        ]);
    }

    private function renderAdmin(string $view, array $data): void
    {
        $doctorSummary = $data['doctor_summary'] ?? null;
        $pendingDoctors = $data['cho_xac_thuc']
            ?? (is_array($doctorSummary) ? ($doctorSummary['pending'] ?? null) : null);
        if ($pendingDoctors === null) {
            $pendingDoctors = $this->bacSiModel->getAdminSummary()['pending'];
        }

        $pendingPayments = $data['cho_xac_nhan_thanh_toan']
            ?? $this->thanhToanModel->countPending();

        $data['admin_notifications'] = [];
        if ((int)$pendingDoctors > 0) {
            $data['admin_notifications'][] = [
                'icon' => 'fa-user-doctor',
                'title' => 'Hồ sơ bác sĩ chờ duyệt',
                'message' => (int)$pendingDoctors . ' hồ sơ đang cần được xác thực.',
                'count' => (int)$pendingDoctors,
                'url' => '/CN/admin/bacsi.php?filter=cho_duyet',
                'action' => 'Xem hồ sơ',
            ];
        }
        if ((int)$pendingPayments > 0) {
            $data['admin_notifications'][] = [
                'icon' => 'fa-money-bill-transfer',
                'title' => 'Thanh toán chờ xác nhận',
                'message' => (int)$pendingPayments . ' giao dịch cần được xử lý.',
                'count' => (int)$pendingPayments,
                'url' => '/CN/admin/thanh-toan.php',
                'action' => 'Xem thanh toán',
            ];
        }
        $data['admin_notification_count'] = (int)$pendingDoctors + (int)$pendingPayments;

        $this->renderOnly($view, $data);
    }

    private function queryString(string $key, string $default = ''): string
    {
        return isset($_GET[$key]) && is_string($_GET[$key])
            ? $_GET[$key]
            : $default;
    }

    private function queryInt(string $key, int $default = 0): int
    {
        $value = $_GET[$key] ?? null;
        $parsed = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        return $parsed === false ? $default : $parsed;
    }

    private function postString(string $key): string
    {
        return isset($_POST[$key]) && is_string($_POST[$key])
            ? $_POST[$key]
            : '';
    }

    private function postInt(string $key): int
    {
        $value = $_POST[$key] ?? null;
        $parsed = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        return $parsed === false ? 0 : $parsed;
    }
}
