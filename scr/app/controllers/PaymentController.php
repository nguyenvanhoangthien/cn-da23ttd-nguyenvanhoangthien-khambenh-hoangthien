<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/LichHenModel.php';
require_once __DIR__ . '/../models/ThanhToanModel.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/payment-config.php';

class PaymentController extends Controller
{
    public function returnResult(): void
    {
        $params = $_GET;
        $secureHash = medbookVnpayScalarParam($params, 'vnp_SecureHash');
        $config = medbookPaymentConfig();
        $signatureValid = medbookVnpayVerifySignature(
            $params,
            $secureHash,
            (string)$config['vnp_hash_secret'],
            'return'
        );

        $transactionRef = medbookVnpayScalarParam($params, 'vnp_TxnRef');
        $responseCode = medbookVnpayScalarParam($params, 'vnp_ResponseCode');
        $transactionStatus = medbookVnpayScalarParam($params, 'vnp_TransactionStatus');
        $amountValue = medbookVnpayScalarParam($params, 'vnp_Amount');
        $paymentModel = new ThanhToanModel();
        $payment = $transactionRef !== ''
            ? $paymentModel->findByTransactionReference($transactionRef)
            : null;
        $storedReference = (string)($payment['ma_tham_chieu_cong_thanh_toan']
            ?? $payment['ma_giao_dich']
            ?? '');
        $expectedAmount = $payment ? (int)round((float)$payment['so_tien'] * 100) : 0;
        $confirmationError = '';
        $returnMatchesPayment = $payment !== null
            && ($payment['moi_truong'] ?? '') === 'thu_nghiem'
            && ($payment['phuong_thuc'] ?? '') === 'vnpay_sandbox'
            && $storedReference !== ''
            && hash_equals($storedReference, $transactionRef)
            && (string)$config['vnp_tmn_code'] !== ''
            && hash_equals(
                (string)$config['vnp_tmn_code'],
                medbookVnpayScalarParam($params, 'vnp_TmnCode')
            )
            && preg_match('/^\d{2}$/', $responseCode) === 1
            && preg_match('/^\d{2}$/', $transactionStatus) === 1
            && ctype_digit($amountValue)
            && (int)$amountValue === $expectedAmount;

        if ($signatureValid && $returnMatchesPayment
            && $responseCode === '00' && $transactionStatus === '00') {
            try {
                $paymentModel->confirmSandbox($transactionRef, (int)$amountValue);
            } catch (BookingConflictException $exception) {
                $confirmationError = $exception->getMessage();
            } catch (Throwable $exception) {
                error_log('VNPay return confirmation failed: ' . $exception->getMessage());
            }
        }

        if ($payment !== null) {
            $paymentModel->expireSandboxPendingByReference($transactionRef);
            $payment = $paymentModel->findByTransactionReference($transactionRef);
        }
        $success = $payment && ($payment['trang_thai'] ?? '') === 'thanh_cong';

        $statusTitle = 'Không thể xác minh giao dịch';
        $statusMessage = 'Thông tin giao dịch chưa khớp nên chưa được ghi nhận là đã thanh toán. Vui lòng kiểm tra lại trong Lịch hẹn.';
        $statusClass = 'danger';
        if (!$signatureValid || !$returnMatchesPayment) {
            $statusTitle = 'Không thể xác minh giao dịch';
            $statusMessage = 'Giao dịch chưa được xác nhận. Vui lòng kiểm tra lại trong Lịch hẹn hoặc thử thanh toán lại.';
        } elseif ($success) {
            $statusTitle = 'Đã thanh toán (thử nghiệm)';
            $statusMessage = 'VNPay Sandbox đã xác nhận giao dịch. Đây là giao dịch thử nghiệm, không trừ tiền thật.';
            $statusClass = 'success';
        } elseif ($confirmationError !== '') {
            $statusTitle = 'Khung giờ không còn trống';
            $statusMessage = $confirmationError . '. Giao dịch chưa được ghi nhận; vui lòng chọn lịch khác.';
            $statusClass = 'warning';
        } elseif ($payment && ($payment['trang_thai'] ?? '') === 'het_han') {
            $statusTitle = 'Giao dịch đã hết hạn';
            $statusMessage = 'Giao dịch thử nghiệm chưa được xác nhận trong thời hạn. Bạn có thể tạo giao dịch Sandbox mới.';
            $statusClass = 'warning';
        } elseif ($responseCode === '24') {
            $statusTitle = 'Giao dịch chưa hoàn tất';
            $statusMessage = 'Bạn đã rời bước thanh toán. Có thể thử lại từ trang thanh toán.';
            $statusClass = 'warning';
        } elseif ($responseCode === '00' && $transactionStatus !== '00') {
            $statusTitle = 'Đang chờ xác nhận';
            $statusMessage = 'VNPay chưa xác nhận giao dịch thành công. Bạn có thể kiểm tra trạng thái hoặc quay lại Lịch hẹn.';
            $statusClass = 'warning';
        } else {
            $statusTitle = 'Thanh toán chưa thành công';
            $statusMessage = 'Giao dịch chưa được xác nhận. Bạn có thể thử thanh toán lại hoặc kiểm tra trạng thái.';
            $statusClass = 'warning';
        }

        $appointmentId = $payment ? (int)$payment['id_lichhen'] : 0;
        $statusToken = $transactionRef !== '' && $config['vnp_hash_secret'] !== ''
            ? hash_hmac('sha256', $transactionRef, $config['vnp_hash_secret'])
            : '';
        $showStatusCheck = $signatureValid && $returnMatchesPayment && !$success
            && $transactionRef !== '' && $statusToken !== '';

        $this->renderOnly('payment/return', [
            'statusTitle' => $statusTitle,
            'statusMessage' => $statusMessage,
            'statusClass' => $statusClass,
            'transactionRef' => $transactionRef,
            'appointmentId' => $appointmentId,
            'statusToken' => $statusToken,
            'showStatusCheck' => $showStatusCheck,
        ]);
    }

    public function createSandbox(): void
    {
        if (($_SESSION['role'] ?? '') !== 'benhnhan') {
            $this->redirect('/CN/public/index.php?url=auth/login');
        }

        $appointmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        if (!$this->isPost() || !medbookCsrfVerify()) {
            $this->renderResult(
                'Phiên thanh toán đã hết hạn',
                'Vui lòng quay lại trang thanh toán và thử lại.',
                $appointmentId,
                403
            );
            return;
        }

        $patientId = (int)($_SESSION['user_id'] ?? 0);
        if ($appointmentId <= 0 || $patientId <= 0) {
            $this->renderResult(
                'Thông tin lịch hẹn không hợp lệ',
                'Vui lòng mở lại lịch hẹn từ trang Lịch hẹn của bạn.',
                0,
                400
            );
            return;
        }

        $appointmentModel = new LichHenModel();
        $appointmentModel->expireUnpaidAppointments($patientId);
        $appointment = $appointmentModel->findPatientPaymentDetails($appointmentId, $patientId);
        if (!$appointment) {
            $this->renderResult(
                'Không tìm thấy lịch hẹn',
                'Lịch hẹn không tồn tại hoặc không thuộc tài khoản của bạn.',
                0,
                404
            );
            return;
        }
        if (!in_array(($appointment['trangthai'] ?? ''), ['cho_thanh_toan', 'cho_xac_nhan'], true)) {
            $this->renderResult(
                'Lịch hẹn không còn chờ thanh toán',
                'Vui lòng kiểm tra trạng thái lịch hẹn trong danh sách Lịch hẹn.',
                $appointmentId,
                409
            );
            return;
        }
        if ($appointment['thanh_toan'] === 'da_thanh_toan') {
            $this->redirect('/CN/payment.php?id=' . $appointmentId . '&already=1');
        }

        $config = medbookPaymentConfig();
        if ($config['vnp_tmn_code'] === '' || $config['vnp_hash_secret'] === '') {
            $this->redirect('/CN/payment.php?id=' . $appointmentId . '&sandbox=missing');
        }

        $paymentUrl = filter_var($config['vnp_payment_url'], FILTER_VALIDATE_URL);
        if ($paymentUrl === false || strtolower((string)parse_url($paymentUrl, PHP_URL_SCHEME)) !== 'https') {
            error_log('VNPay payment URL must be a valid HTTPS URL.');
            $this->redirect('/CN/payment.php?id=' . $appointmentId . '&sandbox=error');
        }

        $vietnamTime = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $vnpCreateDate = $vietnamTime->format('YmdHis');
        $transactionRef = 'MB' . $vnpCreateDate . bin2hex(random_bytes(8));
        $vnpExpireDate = $vietnamTime->modify('+15 minutes')->format('YmdHis');
        $paymentModel = new ThanhToanModel();
        try {
            $paymentModel->createOrUpdateSandboxPending(
                $appointmentId,
                $patientId,
                (float)$appointment['phi_kham'],
                $transactionRef,
                $vnpCreateDate
            );
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            $result = strpos($exception->getMessage(), 'đã có giao dịch chờ xử lý') !== false
                ? 'pending'
                : 'error';
            $this->redirect('/CN/payment.php?id=' . $appointmentId . '&sandbox=' . $result);
        }

        $params = [
            'vnp_Version' => $config['vnp_version'],
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $config['vnp_tmn_code'],
            'vnp_Amount' => (int)round(((float)$appointment['phi_kham'] * 100)),
            'vnp_CurrCode' => $config['vnp_currency'],
            'vnp_TxnRef' => $transactionRef,
            'vnp_OrderInfo' => 'MEDBOOK ' . $appointment['ma_lichhen'],
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => $config['vnp_return_url'],
            'vnp_IpAddr' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'vnp_CreateDate' => $vnpCreateDate,
            'vnp_ExpireDate' => $vnpExpireDate,
        ];

        $paymentUrl = $config['vnp_payment_url'] . '?' . http_build_query(array_merge(
            $params,
            ['vnp_SecureHash' => medbookVnpayBuildHash($params, $config['vnp_hash_secret'])]
        ), '', '&', PHP_QUERY_RFC3986);

        header('Location: ' . $paymentUrl);
        exit;
    }

    private function renderResult(
        string $title,
        string $message,
        int $appointmentId,
        int $httpStatus
    ): void {
        http_response_code($httpStatus);
        $this->renderOnly('payment/return', [
            'statusTitle' => $title,
            'statusMessage' => $message,
            'statusClass' => 'danger',
            'transactionRef' => '',
            'appointmentId' => $appointmentId,
            'statusToken' => '',
            'showStatusCheck' => false,
        ]);
    }
}
