<?php

function medbookVnpayPipeHash(array $params, array $fields, string $secret): string
{
    $values = [];
    foreach ($fields as $field) {
        $value = $params[$field] ?? '';
        if (!is_scalar($value)) {
            throw new RuntimeException('Invalid VNPay QueryDR field.');
        }
        $values[] = (string)$value;
    }

    return hash_hmac('sha512', implode('|', $values), $secret);
}

function medbookVnpayQueryTransactionDate(array $payment, DateTimeZone $timezone): string
{
    $storedDate = (string)($payment['vnp_create_date'] ?? '');
    if (preg_match('/^\d{14}$/', $storedDate)) {
        return $storedDate;
    }

    $reference = (string)($payment['ma_tham_chieu_cong_thanh_toan'] ?? $payment['ma_giao_dich'] ?? '');
    if (preg_match('/^MB(\d{14})(?:[a-f0-9]{8}|[a-f0-9]{16})$/i', $reference, $matches)) {
        $legacyDate = DateTimeImmutable::createFromFormat(
            '!YmdHis',
            $matches[1],
            $timezone
        );
        if ($legacyDate instanceof DateTimeImmutable) {
            return $legacyDate->setTimezone($timezone)->format('YmdHis');
        }
    }

    $createdAt = (string)($payment['created_at'] ?? '');
    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $createdAt,
        $timezone
    );
    if (!$date) {
        throw new RuntimeException('Missing VNPay transaction creation time.');
    }

    return $date->format('YmdHis');
}

function medbookVnpayQueryDr(array $payment, array $config, string $ipAddress): array
{
    $secret = (string)($config['vnp_hash_secret'] ?? '');
    $tmnCode = (string)($config['vnp_tmn_code'] ?? '');
    $queryUrl = (string)($config['vnp_query_url'] ?? '');
    $transactionReference = (string)($payment['ma_tham_chieu_cong_thanh_toan'] ?? $payment['ma_giao_dich'] ?? '');
    $appointmentCode = (string)($payment['ma_lichhen'] ?? '');

    if ($secret === '' || $tmnCode === '' || $transactionReference === '' || $appointmentCode === '') {
        throw new RuntimeException('VNPay QueryDR configuration or payment data is incomplete.');
    }
    if (!filter_var($queryUrl, FILTER_VALIDATE_URL) || strtolower((string)parse_url($queryUrl, PHP_URL_SCHEME)) !== 'https') {
        throw new RuntimeException('VNPay QueryDR URL must use HTTPS.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL is required for VNPay QueryDR.');
    }

    $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $now = new DateTimeImmutable('now', $timezone);
    $request = [
        'vnp_RequestId' => $now->format('YmdHis')
            . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT),
        'vnp_Version' => (string)($config['vnp_version'] ?? '2.1.0'),
        'vnp_Command' => 'querydr',
        'vnp_TmnCode' => $tmnCode,
        'vnp_TxnRef' => $transactionReference,
        'vnp_TransactionDate' => medbookVnpayQueryTransactionDate($payment, $timezone),
        'vnp_CreateDate' => $now->format('YmdHis'),
        'vnp_IpAddr' => filter_var($ipAddress, FILTER_VALIDATE_IP) ? $ipAddress : '127.0.0.1',
        'vnp_OrderInfo' => 'MEDBOOK ' . $appointmentCode,
    ];
    $requestFields = [
        'vnp_RequestId', 'vnp_Version', 'vnp_Command', 'vnp_TmnCode', 'vnp_TxnRef',
        'vnp_TransactionDate', 'vnp_CreateDate', 'vnp_IpAddr', 'vnp_OrderInfo',
    ];
    $request['vnp_SecureHash'] = medbookVnpayPipeHash($request, $requestFields, $secret);

    $caBundle = trim((string)($config['vnp_ca_bundle'] ?? ''));
    if ($caBundle !== '' && !is_file($caBundle)) {
        throw new RuntimeException('Configured VNPay CA bundle was not found.');
    }

    $handle = curl_init($queryUrl);
    if ($handle === false) {
        throw new RuntimeException('Could not initialize VNPay QueryDR request.');
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_USERAGENT => 'MedBookStudentProject/1.0',
        CURLOPT_POSTFIELDS => json_encode($request, JSON_THROW_ON_ERROR),
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($caBundle !== '') {
        $options[CURLOPT_CAINFO] = $caBundle;
    }
    curl_setopt_array($handle, $options);

    $body = curl_exec($handle);
    $httpStatus = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $curlError = curl_error($handle);
    curl_close($handle);

    if ($body === false) {
        throw new RuntimeException('VNPay QueryDR transport failed: ' . $curlError);
    }
    if ($httpStatus !== 200) {
        throw new RuntimeException('VNPay QueryDR returned HTTP ' . $httpStatus . '.');
    }

    try {
        $response = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException('VNPay QueryDR returned invalid JSON.', 0, $exception);
    }
    if (!is_array($response)) {
        throw new RuntimeException('VNPay QueryDR returned an invalid response.');
    }

    $responseFields = [
        'vnp_ResponseId', 'vnp_Command', 'vnp_ResponseCode', 'vnp_Message', 'vnp_TmnCode',
        'vnp_TxnRef', 'vnp_Amount', 'vnp_BankCode', 'vnp_PayDate', 'vnp_TransactionNo',
        'vnp_TransactionType', 'vnp_TransactionStatus', 'vnp_OrderInfo',
        'vnp_PromotionCode', 'vnp_PromotionAmount',
    ];
    $responseHash = strtolower((string)($response['vnp_SecureHash'] ?? ''));
    if ($responseHash === '') {
        $errorCode = (string)($response['vnp_ResponseCode'] ?? 'unknown');
        if (!preg_match('/^\d{2}$/', $errorCode)) {
            $errorCode = 'unknown';
        }
        throw new RuntimeException('VNPay QueryDR returned an unsigned error response (code ' . $errorCode . ').');
    }
    $expectedHash = medbookVnpayPipeHash($response, $responseFields, $secret);
    if (!hash_equals($expectedHash, $responseHash)) {
        throw new RuntimeException('VNPay QueryDR response checksum is invalid.');
    }
    if (($response['vnp_Command'] ?? '') !== 'querydr'
        || ($response['vnp_TmnCode'] ?? '') !== $tmnCode
        || ($response['vnp_TxnRef'] ?? '') !== $transactionReference) {
        throw new RuntimeException('VNPay QueryDR response does not match the payment.');
    }
    if (($response['vnp_ResponseCode'] ?? '') !== '00') {
        throw new RuntimeException('VNPay QueryDR rejected the request with code '
            . (string)($response['vnp_ResponseCode'] ?? 'unknown') . '.');
    }

    return [
        'paid' => (string)($response['vnp_TransactionStatus'] ?? '') === '00',
        'amount' => (string)($response['vnp_Amount'] ?? ''),
        'transaction_no' => (string)($response['vnp_TransactionNo'] ?? ''),
        'transaction_status' => (string)($response['vnp_TransactionStatus'] ?? ''),
    ];
}
