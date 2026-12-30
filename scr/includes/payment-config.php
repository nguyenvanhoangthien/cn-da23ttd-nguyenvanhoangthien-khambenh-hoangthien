<?php

require_once __DIR__ . '/env.php';

function medbookPaymentConfig(): array
{
    $environment = medbookAppEnvironment();
    $suffix = strtoupper($environment);
    $paymentUrl = medbookEnv(
        'VNP_PAYMENT_URL_' . $suffix,
        'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html'
    );
    $queryUrl = medbookEnv(
        'VNP_QUERY_URL_' . $suffix,
        'https://sandbox.vnpayment.vn/merchant_webapi/merchant.html'
    );
    $returnUrl = medbookEnv(
        'VNP_RETURN_URL_' . $suffix,
        $environment === 'hosting'
            ? 'https://datlichkham.freedev.app/payment-return.php'
            : 'http://localhost/CN/payment-return.php'
    );
    $ipnUrl = medbookEnv(
        'VNP_IPN_URL_' . $suffix,
        $environment === 'hosting'
            ? 'https://datlichkham.freedev.app/api/vnpay-ipn.php'
            : 'http://localhost/CN/api/vnpay-ipn.php'
    );

    foreach (['VNP_PAYMENT_URL' => $paymentUrl, 'VNP_QUERY_URL' => $queryUrl] as $name => $url) {
        if (filter_var($url, FILTER_VALIDATE_URL) === false
            || strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            throw new RuntimeException($name . ' must be a valid HTTPS URL.');
        }
    }
    if ($environment === 'hosting') {
        foreach (['VNP_RETURN_URL' => $returnUrl, 'VNP_IPN_URL' => $ipnUrl] as $name => $url) {
            if (filter_var($url, FILTER_VALIDATE_URL) === false
                || strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https') {
                throw new RuntimeException($name . ' must be a valid HTTPS URL in hosting mode.');
            }
        }
    }

    return [
        'environment' => $environment,
        'timezone' => medbookAppTimezone()->getName(),
        'bank_name' => 'MB BANK',
        'bank_account' => '0363750161',
        'bank_owner' => 'NGUYEN VAN HOANG THIEN',
        'bank_bin' => 'MB',
        'vnp_tmn_code' => trim(medbookEnv('VNP_TMN_CODE')),
        'vnp_hash_secret' => trim(medbookEnv('VNP_HASH_SECRET')),
        'vnp_version' => medbookEnv('VNP_API_VERSION', '2.1.0'),
        'vnp_currency' => medbookEnv('VNP_CURRENCY', 'VND'),
        'vnp_payment_url' => $paymentUrl,
        'vnp_query_url' => $queryUrl,
        'vnp_ca_bundle' => medbookEnv(
            'VNP_CA_BUNDLE_' . $suffix,
            ini_get('curl.cainfo') ?: ini_get('openssl.cafile')
        ),
        'vnp_return_url' => $returnUrl,
        'vnp_ipn_url' => $ipnUrl,
    ];
}

function medbookVnpayBuildHash(array $params, string $hashSecret): string
{
    return hash_hmac('sha512', medbookVnpayHashData($params), trim($hashSecret));
}

function medbookVnpayHashData(array $params): string
{
    $vnpParams = [];
    foreach ($params as $key => $value) {
        if (!is_string($key) || strpos($key, 'vnp_') !== 0
            || $key === 'vnp_SecureHash' || $key === 'vnp_SecureHashType') {
            continue;
        }
        if ($value !== null && !is_scalar($value)) {
            throw new InvalidArgumentException('VNPay parameters must be scalar values.');
        }
        $vnpParams[$key] = $value;
    }

    ksort($vnpParams);
    $hashData = '';
    foreach ($vnpParams as $key => $value) {
        if ($value === null || $value === '') {
            continue;
        }
        $hashData .= ($hashData === '' ? '' : '&')
            . urlencode($key) . '=' . urlencode((string)$value);
    }
    return $hashData;
}

function medbookVnpayVerifySignature(
    array $params,
    string $receivedHash,
    string $hashSecret,
    string $context
): bool {
    try {
        $hashData = medbookVnpayHashData($params);
    } catch (Throwable $exception) {
        return false;
    }

    $calculatedHash = hash_hmac('sha512', $hashData, trim($hashSecret));
    $receivedHash = strtolower(trim($receivedHash));
    if (filter_var(medbookEnv('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN)) {
        error_log(
            'VNPay signature [' . $context . '] data=' . $hashData
            . ' calculated=' . $calculatedHash . ' received=' . $receivedHash
        );
    }

    return trim($hashSecret) !== ''
        && preg_match('/^[a-f0-9]{128}$/', $receivedHash) === 1
        && hash_equals($calculatedHash, $receivedHash);
}

function medbookVnpayScalarParam(array $params, string $key): string
{
    $value = $params[$key] ?? '';
    return is_scalar($value) ? (string)$value : '';
}
