<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=33">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include __DIR__ . '/../../../includes/navbar.php'; ?>

<main class="payment-page">
    <div class="payment-page-heading">
        <a href="/CN/lich-hen.php" class="payment-back"><i class="fa fa-arrow-left"></i> Quay lại lịch hẹn</a>
        <div>
            <p>Thanh toán dịch vụ y tế</p>
            <h1>Hoàn tất thanh toán</h1>
        </div>
    </div>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= htmlspecialchars($msg_type, ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['sent'])): ?>
    <div class="payment-notice is-warning">
        <i class="fa fa-clock"></i>
        <div><strong>Đã gửi xác nhận thanh toán</strong><span>Trạng thái đang chờ Admin kiểm tra giao dịch thực tế.</span></div>
    </div>
    <?php endif; ?>

    <?php if ($da_thanh_toan): ?>
    <div class="payment-notice is-success">
        <i class="fa fa-circle-check"></i>
        <div>
            <strong>Thanh toán thành công</strong>
            <span><?= (($tt['moi_truong'] ?? 'thuc') === 'thu_nghiem') ? 'Đã thanh toán (thử nghiệm) – không trừ tiền thật.' : 'Giao dịch đã được xác minh.' ?></span>
        </div>
    </div>
    <?php endif; ?>

    <section class="payment-summary">
        <div class="payment-summary-main">
            <div class="payment-appointment-code">
                <span>Mã lịch hẹn</span>
                <strong><?= htmlspecialchars($lh['ma_lichhen'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <div class="payment-summary-grid">
                <div><span>Bệnh nhân</span><strong><?= htmlspecialchars($lh['ten_benhnhan'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div><span>Bác sĩ</span><strong><?= htmlspecialchars($lh['ten_bacsi'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div><span>Chuyên khoa</span><strong><?= htmlspecialchars($lh['ten_ck'] ?? '—', ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div><span>Hình thức khám</span><strong><?= $lh['loai_kham'] === 'truc_tuyen' ? 'Tư vấn trực tuyến' : 'Khám tại phòng' ?></strong></div>
                <div><span>Ngày giờ khám</span><strong><?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?> · <?= date('H:i', strtotime($lh['gio_kham'])) ?></strong></div>
            </div>
        </div>
        <div class="payment-summary-total">
            <span>Tổng thanh toán</span>
            <strong><?= number_format((float)$lh['phi_kham'], 0, ',', '.') ?><small>đ</small></strong>
            <span class="payment-status <?= htmlspecialchars($payment_status_class, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($payment_status_text, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
    </section>

    <?php if (!$da_thanh_toan && $lh['trangthai'] !== 'da_huy'): ?>
    <section class="payment-method-section">
        <div class="payment-section-heading">
            <span>Chọn phương thức thanh toán</span>
            <small>Bạn chỉ có thể thanh toán một lần cho lịch hẹn này</small>
        </div>

        <div class="payment-method-grid">
            <label class="payment-method-card <?= $selected_payment_method === 'qr' ? 'is-selected' : '' ?> <?= ($sandbox_pending_unverified || $is_other_payment_pending) ? 'is-disabled' : '' ?>"
                   data-method="qr"
                   aria-disabled="<?= ($sandbox_pending_unverified || $is_other_payment_pending) ? 'true' : 'false' ?>">
                <input type="radio" name="payment_method" value="qr"
                    <?= $selected_payment_method === 'qr' ? 'checked' : '' ?>
                    <?= ($sandbox_pending_unverified || $is_other_payment_pending) ? 'disabled' : '' ?>>
                <div class="payment-method-card-head">
                    <span class="payment-method-icon"><i class="fa fa-qrcode"></i></span>
                    <span><strong>QR ngân hàng</strong><small>Chuyển khoản VietQR thật</small></span>
                    <i class="fa fa-circle-check payment-method-check"></i>
                </div>
                <div class="payment-method-qr">
                    <img src="<?= htmlspecialchars($qr_url, ENT_QUOTES, 'UTF-8') ?>"
                         alt="Mã VietQR thanh toán"
                         onerror="this.onerror=null;this.src='/CN/images/mbbank-qr.jpg';">
                    <small>Quét bằng ứng dụng ngân hàng</small>
                </div>
                <?php if ($sandbox_pending_unverified): ?>
                <small class="payment-method-lock-note">Giao dịch Sandbox đang xử lý; hãy kiểm tra trạng thái trước khi chọn phương thức khác.</small>
                <?php elseif ($is_other_payment_pending): ?>
                <small class="payment-method-lock-note">Giao dịch hiện tại đang chờ xử lý. Admin cần đối chiếu trước khi đổi phương thức.</small>
                <?php endif; ?>
            </label>

            <label class="payment-method-card <?= $selected_payment_method === 'sandbox' ? 'is-selected' : '' ?> <?= ($is_qr_payment_pending || $is_other_payment_pending) ? 'is-disabled' : '' ?>"
                   data-method="sandbox"
                   aria-disabled="<?= ($is_qr_payment_pending || $is_other_payment_pending) ? 'true' : 'false' ?>">
                <input type="radio" name="payment_method" value="sandbox"
                    <?= $selected_payment_method === 'sandbox' ? 'checked' : '' ?>
                    <?= ($is_qr_payment_pending || $is_other_payment_pending) ? 'disabled' : '' ?>>
                <div class="payment-method-card-head">
                    <span class="payment-method-icon is-sandbox"><i class="fa fa-flask"></i></span>
                    <span><strong>Thanh toán Sandbox</strong><small>Thử nghiệm VNPay, không trừ tiền</small></span>
                    <i class="fa fa-circle-check payment-method-check"></i>
                </div>
                <div class="payment-sandbox-preview">
                    <span class="sandbox-badge">VNPay Sandbox – Thanh toán thử nghiệm, không sử dụng tiền thật</span>
                    <h3>VNPay Sandbox</h3>
                    <p>Tạo giao dịch thử nghiệm độc lập với doanh thu thực tế.</p>
                    <?php if (!$sandbox_ready): ?>
                    <div class="sandbox-config-alert">Sandbox chưa được cấu hình đầy đủ.</div>
                    <?php endif; ?>
                </div>
                <?php if ($is_qr_payment_pending): ?>
                <small class="payment-method-lock-note">Bạn đã gửi yêu cầu chuyển khoản QR. Hãy chờ Admin xác nhận hoặc từ chối trước khi đổi phương thức.</small>
                <?php elseif ($is_other_payment_pending): ?>
                <small class="payment-method-lock-note">Giao dịch hiện tại đang chờ xử lý. Admin cần đối chiếu trước khi đổi phương thức.</small>
                <?php endif; ?>
            </label>
        </div>

        <div class="payment-method-panel <?= $selected_payment_method === 'qr' ? 'is-active' : '' ?>" id="payment-panel-qr">
            <?php if ($is_qr_payment_pending): ?>
            <div class="payment-awaiting">
                <span><i class="fa fa-hourglass-half"></i></span>
                <div>
                    <strong>Đang chờ Admin xác nhận thanh toán</strong>
                    <p>Hệ thống chưa ghi nhận thanh toán thành công. Không chuyển khoản lại nếu giao dịch trước đó đã được gửi.</p>
                    <?php if (!empty($tt['ma_giao_dich_ngan_hang'])): ?>
                    <p>Mã giao dịch bệnh nhân cung cấp: <strong><?= htmlspecialchars($tt['ma_giao_dich_ngan_hang'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php elseif ($sandbox_pending_unverified): ?>
            <div class="payment-awaiting">
                <span><i class="fa fa-hourglass-half"></i></span>
                <div>
                    <strong><?= $sandbox_expired ? 'VNPay Sandbox đã hết thời hạn nhưng chưa được đối soát' : 'VNPay Sandbox đang xử lý giao dịch' ?></strong>
                    <p>Không chuyển khoản QR hoặc tạo thêm giao dịch cho đến khi QueryDR/IPN xác minh trạng thái giao dịch cũ.</p>
                </div>
            </div>
            <?php elseif ($is_other_payment_pending): ?>
            <div class="payment-awaiting">
                <span><i class="fa fa-hourglass-half"></i></span>
                <div>
                    <strong>Giao dịch hiện tại đang chờ xử lý</strong>
                    <p>Admin cần đối chiếu giao dịch này trước khi bạn có thể chọn phương thức thanh toán khác.</p>
                </div>
            </div>
            <?php else: ?>
            <div class="payment-bank-grid">
                <div class="payment-bank-details">
                    <div class="payment-copy-row"><span>Ngân hàng</span><strong><?= htmlspecialchars($bank['ten'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                    <div class="payment-copy-row">
                        <span>Số tài khoản</span>
                        <strong id="payment-account"><?= htmlspecialchars($bank['stk'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <button type="button" class="payment-copy" data-copy-target="payment-account"><i class="fa fa-copy"></i> Sao chép</button>
                    </div>
                    <div class="payment-copy-row"><span>Chủ tài khoản</span><strong><?= htmlspecialchars($bank['chu_tk'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                    <div class="payment-copy-row">
                        <span>Số tiền</span>
                        <strong id="payment-amount"><?= number_format((float)$lh['phi_kham'], 0, ',', '.') ?>đ</strong>
                        <button type="button" class="payment-copy" data-copy-target="payment-amount"><i class="fa fa-copy"></i> Sao chép</button>
                    </div>
                    <div class="payment-copy-row">
                        <span>Nội dung</span>
                        <strong id="payment-content"><?= htmlspecialchars($bank['noi_dung'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <button type="button" class="payment-copy" data-copy-target="payment-content"><i class="fa fa-copy"></i> Sao chép</button>
                    </div>
                </div>
            </div>

            <form method="POST" class="payment-confirm-form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="xac_nhan_chuyen_khoan" value="1">
                <label for="bank-transaction-reference">Mã giao dịch chuyển khoản (không bắt buộc)</label>
                <input type="text" id="bank-transaction-reference" name="ma_giao_dich_ngan_hang"
                       maxlength="100" pattern="[A-Za-z0-9._/-]*" autocomplete="off"
                       placeholder="Nhập mã giao dịch hiển thị trong ứng dụng ngân hàng">
                <button type="submit" class="payment-primary-button">
                    <i class="fa fa-circle-check"></i> Tôi đã chuyển khoản
                </button>
                <small>Nhấn nút này chỉ gửi yêu cầu chờ xác nhận. Số tiền chưa được xác nhận thành công cho đến khi Admin đối soát.</small>
            </form>
            <?php endif; ?>
        </div>

        <div class="payment-method-panel <?= $selected_payment_method === 'sandbox' ? 'is-active' : '' ?>" id="payment-panel-sandbox">
            <?php if ($is_qr_payment_pending): ?>
            <div class="payment-awaiting">
                <span><i class="fa fa-hourglass-half"></i></span>
                <div>
                    <strong>Yêu cầu chuyển khoản QR đang chờ Admin kiểm tra</strong>
                    <p>Không tạo giao dịch VNPay mới cho cùng lịch hẹn khi yêu cầu QR chưa được xử lý.</p>
                </div>
            </div>
            <?php elseif ($is_other_payment_pending): ?>
            <div class="payment-awaiting">
                <span><i class="fa fa-hourglass-half"></i></span>
                <div>
                    <strong>Không thể tạo giao dịch VNPay mới</strong>
                    <p>Admin cần đối chiếu giao dịch hiện tại trước khi bạn có thể đổi phương thức thanh toán.</p>
                </div>
            </div>
            <?php elseif ($is_sandbox_payment && in_array(($tt['trang_thai'] ?? ''), ['cho_xu_ly', 'het_han'], true)): ?>
            <div class="payment-awaiting">
                <span><i class="fa fa-hourglass-half"></i></span>
                <div>
                    <strong><?= $sandbox_expired ? 'Giao dịch Sandbox đã quá thời hạn thanh toán' : 'Giao dịch Sandbox đang chờ xác minh' ?></strong>
                    <p>VNPay Sandbox – Thử nghiệm, không trừ tiền thật. Giao dịch chỉ được xác nhận khi VNPay trả kết quả hợp lệ.</p>
                    <?php if ($sandbox_expired): ?>
                    <p>Giao dịch quá 15 phút đã chuyển sang Hết hạn. Bạn có thể kiểm tra lại hoặc tạo giao dịch mới.</p>
                    <?php endif; ?>
                    <?php if ($sandbox_transaction_reference !== '' && $sandbox_status_token !== ''): ?>
                    <button type="button" class="payment-secondary-button" id="payment-check-sandbox">
                        <i class="fa fa-rotate"></i> Kiểm tra trạng thái VNPay
                    </button>
                    <span id="payment-sandbox-status" aria-live="polite"></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($sandbox_expired && $sandbox_can_start): ?>
            <form method="POST" action="/CN/payment-sandbox-create.php?id=<?= (int)$lh['id'] ?>" class="payment-confirm-form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="payment-primary-button is-sandbox">
                    <i class="fa fa-arrow-rotate-right"></i> Tạo giao dịch Sandbox mới
                </button>
            </form>
            <?php endif; ?>
            <?php elseif (($tt['trang_thai'] ?? '') === 'that_bai' && $is_sandbox_payment): ?>
            <div class="payment-awaiting">
                <span><i class="fa fa-circle-xmark"></i></span>
                <div>
                    <strong><?= htmlspecialchars($payment_status_text, ENT_QUOTES, 'UTF-8') ?></strong>
                    <p>VNPay Sandbox không sử dụng tiền thật. Bạn có thể thử lại sau khi kiểm tra kết quả giao dịch trước.</p>
                </div>
            </div>
            <form method="POST" action="/CN/payment-sandbox-create.php?id=<?= (int)$lh['id'] ?>" class="payment-confirm-form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="payment-primary-button is-sandbox" <?= $sandbox_can_start ? '' : 'disabled' ?>>
                    <i class="fa fa-arrow-rotate-right"></i> Thử lại VNPay Sandbox
                </button>
            </form>
            <?php else: ?>
            <form method="POST" action="/CN/payment-sandbox-create.php?id=<?= (int)$lh['id'] ?>" class="payment-confirm-form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="payment-primary-button is-sandbox" <?= $sandbox_can_start ? '' : 'disabled' ?>>
                    <i class="fa fa-arrow-up-right-from-square"></i> Thanh toán thử VNPay Sandbox
                </button>
                <small>Giao dịch Sandbox được xác minh bằng chữ ký và IPN/QueryDR, không cộng vào doanh thu thực tế.</small>
            </form>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="payment-actions">
        <button type="button" class="payment-secondary-button" onclick="window.print()"><i class="fa fa-print"></i> Xuất phiếu PDF</button>
        <?php if ($da_thanh_toan): ?>
        <a href="/CN/public/index.php?url=patient/phieu-thanh-toan&id=<?= (int)$lh['id'] ?>" target="_blank" class="payment-secondary-button">Xem phiếu xác nhận</a>
        <?php endif; ?>
    </div>
</main>

<script>
document.querySelectorAll('.payment-method-card').forEach(card => {
    card.addEventListener('click', () => {
        if (card.querySelector('input[type="radio"]').disabled) return;
        document.querySelectorAll('.payment-method-card').forEach(item => item.classList.remove('is-selected'));
        card.classList.add('is-selected');
        card.querySelector('input[type="radio"]').checked = true;
        document.querySelectorAll('.payment-method-panel').forEach(panel => panel.classList.remove('is-active'));
        document.getElementById('payment-panel-' + card.dataset.method)?.classList.add('is-active');
    });
});

const checkSandboxButton = document.getElementById('payment-check-sandbox');
if (checkSandboxButton) {
    checkSandboxButton.addEventListener('click', async () => {
        const status = document.getElementById('payment-sandbox-status');
        checkSandboxButton.disabled = true;
        status.textContent = 'Đang kiểm tra IPN/QueryDR...';
        try {
            const query = new URLSearchParams({
                txn: <?= json_encode($sandbox_transaction_reference, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                token: <?= json_encode($sandbox_status_token, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
            });
            const response = await fetch(<?= json_encode(medbookUrl('api/payment-status.php')) ?> + '?' + query.toString(), {
                cache: 'no-store'
            });
            const result = await response.json();
            if (!response.ok) throw new Error('Không thể kiểm tra trạng thái giao dịch.');
            if (result.status === 'thanh_cong') {
                status.textContent = 'VNPay đã xác minh giao dịch thành công.';
                window.location.reload();
            } else if (result.status === 'that_bai' || result.status === 'het_han') {
                status.textContent = result.status === 'het_han'
                    ? 'Giao dịch đã hết hạn. Bạn có thể tạo giao dịch Sandbox mới.'
                    : 'Giao dịch chưa thành công. Bạn có thể thử lại.';
                window.location.reload();
            } else if (result.verification === 'querydr_unavailable') {
                status.textContent = 'QueryDR hiện không khả dụng; giao dịch vẫn đang chờ xác minh.';
            } else {
                status.textContent = 'Chưa có xác minh thành công. Giao dịch vẫn đang chờ.';
            }
        } catch (error) {
            status.textContent = error.message || 'Không thể kiểm tra trạng thái giao dịch.';
        } finally {
            checkSandboxButton.disabled = false;
        }
    });
}

document.querySelectorAll('[data-copy-target]').forEach(button => {
    button.addEventListener('click', async () => {
        const text = document.getElementById(button.dataset.copyTarget).textContent.trim();
        await navigator.clipboard.writeText(text);
        const original = button.innerHTML;
        button.innerHTML = '<i class="fa fa-check"></i> Đã sao chép';
        setTimeout(() => { button.innerHTML = original; }, 1800);
    });
});
</script>
</body>
</html>
