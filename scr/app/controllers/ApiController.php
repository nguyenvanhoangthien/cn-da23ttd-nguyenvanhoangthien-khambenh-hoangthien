<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/BacSiModel.php';
require_once __DIR__ . '/../models/LichHenModel.php';
require_once __DIR__ . '/../models/ThanhToanModel.php';
require_once __DIR__ . '/../models/NotificationModel.php';
require_once __DIR__ . '/../../includes/payment-config.php';
require_once __DIR__ . '/../../includes/vnpay-querydr.php';

class ApiController extends Controller
{
    public function notificationRead(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || empty($_SESSION['user_id'])
            || ($_SESSION['role'] ?? '') !== 'benhnhan') {
            $this->json(['error' => 'unauthorized'], 403);
        }
        require_once __DIR__ . '/../../includes/csrf.php';
        if (!medbookCsrfVerify()) {
            $this->json(['error' => 'invalid_csrf'], 403);
        }
        $notificationId = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$notificationId || $notificationId < 1) {
            $this->json(['error' => 'invalid_notification'], 400);
        }
        try {
            (new NotificationModel())->markRead((int)$notificationId, (int)$_SESSION['user_id']);
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            $this->json(['error' => 'notification_update_failed'], 500);
        }
        $this->json(['ok' => true]);
    }

    public function bookingSlots(): void
    {
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'benhnhan') {
            $this->json(['error' => 'Vui lòng đăng nhập bằng tài khoản bệnh nhân.'], 403);
        }

        $doctorId = filter_var($_GET['bacsi'] ?? null, FILTER_VALIDATE_INT);
        $dateValue = $_GET['ngay'] ?? '';
        $date = is_string($dateValue) ? trim($dateValue) : '';
        $visitTypeValue = $_GET['loai'] ?? '';
        $visitType = is_string($visitTypeValue) ? $visitTypeValue : '';

        if (!$doctorId || $doctorId < 1 || !LichHenModel::isValidBookingDate($date)
            || !in_array($visitType, ['tai_phong', 'truc_tuyen'], true)) {
            $this->json(['error' => 'Thông tin ngày khám hoặc hình thức khám không hợp lệ.'], 400);
        }

        try {
            $bacSiModel = new BacSiModel();
            if (!$bacSiModel->findActiveById($doctorId)) {
                $this->json(['error' => 'Không tìm thấy bác sĩ đang hoạt động.'], 404);
            }

            $shifts = (new LichHenModel())->loadAvailableBookingSlots(
                $doctorId,
                $date,
                $visitType
            );
        } catch (RuntimeException $error) {
            error_log($error->getMessage());
            $this->json(['error' => 'Không thể tải lịch khám. Vui lòng thử lại.'], 500);
        }

        $this->json(['shifts' => $shifts]);
    }

    public function paymentStatus(): void
    {
        header('Cache-Control: no-store, private');

        $transactionReference = $_GET['txn'] ?? '';
        $token = $_GET['token'] ?? '';
        if (!is_string($transactionReference) || !preg_match('/^[A-Za-z0-9_-]{1,100}$/', $transactionReference)
            || !is_string($token)) {
            $this->json(['error' => 'invalid_transaction'], 400);
        }

        $config = medbookPaymentConfig();
        $expectedToken = hash_hmac('sha256', $transactionReference, $config['vnp_hash_secret']);
        if ($config['vnp_hash_secret'] === '' || !hash_equals($expectedToken, $token)) {
            $this->json(['error' => 'invalid_token'], 403);
        }

        $paymentModel = new ThanhToanModel();
        $payment = $paymentModel->findByTransactionReference($transactionReference);
        if (!$payment || ($payment['moi_truong'] ?? '') !== 'thu_nghiem') {
            $this->json(['error' => 'not_found'], 404);
        }

        $paymentModel->expireSandboxPendingByReference($transactionReference);
        $payment = $paymentModel->findByTransactionReference($transactionReference);
        $verification = 'not_needed';
        if (in_array(($payment['trang_thai'] ?? ''), ['cho_xu_ly', 'het_han'], true)
            && ($payment['phuong_thuc'] ?? '') === 'vnpay_sandbox') {
            $queryPayment = $paymentModel->claimSandboxQueryDr($transactionReference);
            if ($queryPayment) {
                try {
                    $queryResult = medbookVnpayQueryDr(
                        $queryPayment,
                        $config,
                        (string)($_SERVER['SERVER_ADDR'] ?? '127.0.0.1')
                    );
                    $expectedAmount = (int)round((float)$queryPayment['so_tien'] * 100);
                    if (!ctype_digit($queryResult['amount']) || (int)$queryResult['amount'] !== $expectedAmount) {
                        throw new RuntimeException('VNPay QueryDR returned a mismatched amount.');
                    }

                    if ($queryResult['paid']) {
                        $paymentModel->confirmSandbox(
                            $transactionReference,
                            (int)$queryResult['amount']
                        );
                        $currentPayment = $paymentModel->findByTransactionReference($transactionReference);
                        $verification = ($currentPayment['trang_thai'] ?? '') === 'thanh_cong'
                            ? 'querydr_confirmed'
                            : 'querydr_pending';
                    } else {
                        $paymentModel->expireSandboxPendingByReference($transactionReference);
                        $currentPayment = $paymentModel->findByTransactionReference($transactionReference);
                        $verification = ($currentPayment['trang_thai'] ?? '') === 'het_han'
                            ? 'querydr_expired'
                            : 'querydr_pending';
                    }
                } catch (RuntimeException $exception) {
                    error_log('VNPay QueryDR verification failed: ' . $exception->getMessage());
                    $verification = 'querydr_unavailable';
                }
            } else {
                $verification = 'querydr_throttled';
            }

            $payment = $paymentModel->findByTransactionReference($transactionReference);
        }

        $this->json([
            'status' => $payment['trang_thai'],
            'environment' => $payment['moi_truong'],
            'verification' => $verification,
        ]);
    }

    public function vnpayIpn(): void
    {
        $params = $_GET;
        $secureHash = medbookVnpayScalarParam($params, 'vnp_SecureHash');
        $config = medbookPaymentConfig();
        $signatureValid = medbookVnpayVerifySignature(
            $params,
            $secureHash,
            (string)$config['vnp_hash_secret'],
            'ipn'
        );
        $responseCode = medbookVnpayScalarParam($_GET, 'vnp_ResponseCode');
        $transactionStatus = medbookVnpayScalarParam($_GET, 'vnp_TransactionStatus');
        $transactionRef = medbookVnpayScalarParam($_GET, 'vnp_TxnRef');
        $amountValue = medbookVnpayScalarParam($_GET, 'vnp_Amount');

        if ($config['vnp_tmn_code'] === ''
            || !$signatureValid
            || !hash_equals((string)$config['vnp_tmn_code'], medbookVnpayScalarParam($_GET, 'vnp_TmnCode'))) {
            $this->json(['RspCode'=>'97','Message'=>'Invalid Checksum']);
        }
        if ($transactionRef === '' || !ctype_digit($amountValue) || (int)$amountValue <= 0) {
            $this->json(['RspCode'=>'01','Message'=>'Order not found']);
        }

        $paymentModel = new ThanhToanModel();
        $payment = $paymentModel->findByTransactionReference($transactionRef);
        if (!$payment) {
            $this->json(['RspCode'=>'01','Message'=>'Order not found']);
        }
        if (($payment['moi_truong'] ?? '') !== 'thu_nghiem'
            || ($payment['phuong_thuc'] ?? '') !== 'vnpay_sandbox') {
            $this->json(['RspCode'=>'04','Message'=>'Payment method mismatch']);
        }
        $expectedAmount = (int)round((float)$payment['so_tien'] * 100);
        if ((int)$amountValue !== $expectedAmount) {
            $this->json(['RspCode'=>'04','Message'=>'Invalid amount']);
        }

        if (($payment['trang_thai'] ?? '') === 'thanh_cong') {
            $this->json(['RspCode'=>'02','Message'=>'Order already confirmed']);
        }

        if ($responseCode === '00' && $transactionStatus === '00') {
            try {
                $confirmed = $paymentModel->confirmSandbox($transactionRef, (int)$amountValue);
                $this->json([
                    'RspCode' => $confirmed ? '00' : '01',
                    'Message' => $confirmed ? 'Confirm Success' : 'Confirm Failed',
                ]);
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
                $this->json(['RspCode'=>'99','Message'=>'Unknown error']);
            }
        }

        $this->json(['RspCode'=>'00','Message'=>'Transaction recorded']);
    }
}
