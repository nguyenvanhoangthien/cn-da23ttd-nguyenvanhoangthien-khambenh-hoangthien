<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($statusTitle, ENT_QUOTES, 'UTF-8') ?> - MedBook</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(medbookUrl('style.css?v=32'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include __DIR__ . '/../../../includes/navbar.php'; ?>

<main class="payment-return-page">
    <section class="payment-return-card is-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
        <i class="fa <?= $statusClass === 'success'
            ? 'fa-circle-check'
            : ($statusClass === 'danger' ? 'fa-circle-exclamation' : 'fa-clock') ?>"
            aria-hidden="true"></i>
        <h1><?= htmlspecialchars($statusTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($transactionRef !== ''): ?>
        <div class="payment-return-reference">
            Mã giao dịch
            <strong><?= htmlspecialchars($transactionRef, ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
        <?php endif; ?>
        <?php if (!empty($showStatusCheck)): ?>
        <p id="payment-status-poll" class="payment-return-poll" aria-live="polite">
            Có thể kiểm tra trạng thái với VNPay nếu kết quả chưa cập nhật.
        </p>
        <button type="button" class="payment-secondary-button" id="payment-return-check">
            <i class="fa fa-rotate" aria-hidden="true"></i> Kiểm tra trạng thái VNPay
        </button>
        <?php endif; ?>
        <div class="payment-return-actions">
            <?php if ($appointmentId > 0 && $statusClass !== 'success'): ?>
            <a href="<?= htmlspecialchars(medbookUrl('payment.php?id=' . $appointmentId), ENT_QUOTES, 'UTF-8') ?>"
               class="payment-primary-button">
                <i class="fa fa-arrow-rotate-right" aria-hidden="true"></i> Thanh toán lại
            </a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars(medbookUrl('lich-hen.php'), ENT_QUOTES, 'UTF-8') ?>"
               class="payment-secondary-button">Về lịch hẹn</a>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../../../includes/footer.php'; ?>

<?php if (!empty($showStatusCheck)): ?>
<script>
(() => {
    const button = document.getElementById('payment-return-check');
    const statusLine = document.getElementById('payment-status-poll');
    const transaction = <?= json_encode($transactionRef, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const token = <?= json_encode($statusToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    button.addEventListener('click', async () => {
        button.disabled = true;
        statusLine.textContent = 'Đang kiểm tra trạng thái VNPay...';
        try {
            const query = new URLSearchParams({txn: transaction, token});
            const response = await fetch(
                <?= json_encode(medbookUrl('api/payment-status.php')) ?> + '?' + query.toString(),
                {cache: 'no-store'}
            );
            const result = await response.json();
            if (!response.ok) throw new Error();
            if (result.status === 'thanh_cong') {
                window.location.reload();
                return;
            }
            if (result.status === 'het_han') {
                statusLine.textContent = 'Giao dịch đã hết hạn. Bạn có thể tạo giao dịch Sandbox mới.';
            } else if (result.verification === 'querydr_unavailable') {
                statusLine.textContent = 'Chưa thể đối soát với VNPay. Vui lòng thử lại sau.';
            } else {
                statusLine.textContent = 'VNPay chưa xác nhận thanh toán thành công.';
            }
        } catch (error) {
            statusLine.textContent = 'Không thể kiểm tra trạng thái lúc này. Vui lòng thử lại sau.';
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
<?php endif; ?>
</body>
</html>
