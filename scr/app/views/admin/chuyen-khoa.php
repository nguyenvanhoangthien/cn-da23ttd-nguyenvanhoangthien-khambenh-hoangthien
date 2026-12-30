<?php
$filterParams = [
    'search' => $specialty_search,
    'status' => $specialty_status_filter,
    'sort' => $specialty_sort,
];
$formAction = medbookUrl('admin/chuyenkhoa.php');
$doctorListUrl = static function (int $id): string {
    return medbookUrl('admin/bacsi.php') . '?' . http_build_query(['specialty' => $id]);
};
$formData = $form_data + [
    'ten' => '',
    'mota' => '',
    'icon' => 'fa-stethoscope',
    'benh_thuong_gap' => '',
    'khi_nao_nen_kham' => '',
    'dich_vu' => '',
    'trangthai' => 1,
];
$selectedIcon = in_array($formData['icon'], $specialty_icon_options, true)
    ? $formData['icon']
    : 'fa-stethoscope';
$existingNamesJson = json_encode(
    $specialty_names,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chuyên khoa - Quản trị</title>
    <link rel="stylesheet" href="/CN/style.css?v=32">
    <link rel="stylesheet" href="/CN/assets/admin-specialty.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include __DIR__ . '/../../../admin/includes/navbar.php'; ?>

<main class="page-shell role-page admin-specialties-page">
    <section class="admin-specialty-heading" aria-labelledby="specialty-page-title">
        <div>
            <p class="page-eyebrow">QUẢN TRỊ DANH MỤC</p>
            <h1 class="page-title" id="specialty-page-title">Chuyên khoa</h1>
            <p class="page-subtitle">Quản lý danh mục chuyên môn, trạng thái hiển thị và bác sĩ phụ trách.</p>
        </div>
        <button type="button" class="admin-specialty-primary" data-open-create>
            <i class="fa fa-plus" aria-hidden="true"></i> Thêm chuyên khoa
        </button>
    </section>

    <?php if ($msg !== ''): ?>
    <div class="admin-specialty-toast is-<?= htmlspecialchars($msg_type ?: 'info', ENT_QUOTES, 'UTF-8') ?>" role="<?= $msg_type === 'danger' ? 'alert' : 'status' ?>" aria-live="polite">
        <i class="fa <?= $msg_type === 'success' ? 'fa-circle-check' : 'fa-circle-info' ?>" aria-hidden="true"></i>
        <span><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></span>
        <button type="button" class="admin-specialty-icon-button" data-dismiss-toast aria-label="Đóng thông báo">
            <i class="fa fa-xmark" aria-hidden="true"></i>
        </button>
    </div>
    <?php endif; ?>

    <section class="admin-specialty-stats" aria-label="Thống kê chuyên khoa">
        <article class="admin-specialty-stat">
            <span class="admin-specialty-stat-icon is-blue"><i class="fa fa-layer-group" aria-hidden="true"></i></span>
            <div><p>Tổng chuyên khoa</p><strong><?= (int)$specialty_stats['total'] ?></strong></div>
        </article>
        <article class="admin-specialty-stat">
            <span class="admin-specialty-stat-icon is-green"><i class="fa fa-circle-check" aria-hidden="true"></i></span>
            <div><p>Đang hoạt động</p><strong><?= (int)$specialty_stats['active'] ?></strong></div>
        </article>
        <article class="admin-specialty-stat">
            <span class="admin-specialty-stat-icon is-gray"><i class="fa fa-eye-slash" aria-hidden="true"></i></span>
            <div><p>Đang ẩn</p><strong><?= (int)$specialty_stats['hidden'] ?></strong></div>
        </article>
        <article class="admin-specialty-stat">
            <span class="admin-specialty-stat-icon is-purple"><i class="fa fa-user-doctor" aria-hidden="true"></i></span>
            <div><p>Chưa có bác sĩ</p><strong><?= (int)$specialty_stats['without_doctors'] ?></strong></div>
        </article>
    </section>

    <form method="GET" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" class="admin-specialty-toolbar">
        <label class="admin-specialty-search">
            <span class="visually-hidden">Tìm chuyên khoa theo tên</span>
            <i class="fa fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" name="search" value="<?= htmlspecialchars($specialty_search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm theo tên chuyên khoa">
        </label>
        <label class="admin-specialty-select">
            <span class="visually-hidden">Lọc theo trạng thái</span>
            <select name="status">
                <option value="all" <?= $specialty_status_filter === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                <option value="active" <?= $specialty_status_filter === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                <option value="hidden" <?= $specialty_status_filter === 'hidden' ? 'selected' : '' ?>>Đã ẩn</option>
            </select>
        </label>
        <label class="admin-specialty-select">
            <span class="visually-hidden">Sắp xếp danh sách</span>
            <select name="sort">
                <option value="name" <?= $specialty_sort === 'name' ? 'selected' : '' ?>>Tên A–Z</option>
                <option value="doctors" <?= $specialty_sort === 'doctors' ? 'selected' : '' ?>>Nhiều bác sĩ nhất</option>
            </select>
        </label>
        <button type="submit" class="admin-specialty-filter-button">Lọc</button>
        <a href="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" class="admin-specialty-reset">Xóa lọc</a>
    </form>

    <section class="admin-specialty-list" aria-labelledby="specialty-list-title">
        <div class="admin-specialty-list-heading">
            <div>
                <h2 id="specialty-list-title">Danh sách chuyên khoa</h2>
                <p><?= (int)$specialty_count ?> kết quả phù hợp</p>
            </div>
        </div>

        <div class="admin-specialty-table-wrap">
            <table class="admin-specialty-table">
                <thead>
                    <tr>
                        <th scope="col">Chuyên khoa</th>
                        <th scope="col">Số bác sĩ</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Cập nhật lần cuối</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$ck_list): ?>
                    <tr>
                        <td colspan="5" class="admin-specialty-empty">
                            <span class="admin-specialty-empty-icon"><i class="fa fa-folder-open" aria-hidden="true"></i></span>
                            <strong><?= (int)$specialty_stats['total'] === 0 ? 'Chưa có chuyên khoa nào' : 'Không tìm thấy chuyên khoa phù hợp' ?></strong>
                            <span>Thử thay đổi bộ lọc hoặc thêm chuyên khoa mới.</span>
                            <button type="button" class="admin-specialty-primary" data-open-create>
                                <i class="fa fa-plus" aria-hidden="true"></i> Thêm chuyên khoa
                            </button>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ck_list as $ck):
                        $rowIcon = in_array($ck['icon'] ?? '', $specialty_icon_options, true)
                            ? $ck['icon']
                            : 'fa-stethoscope';
                        $description = (string)($ck['mota'] ?? '');
                        $updatedAt = $ck['updated_at'] ?? $ck['created_at'] ?? '';
                        $updatedTimestamp = $updatedAt !== '' ? strtotime((string)$updatedAt) : false;
                        $editQuery = $filterParams + ['page' => $specialty_pagination['page'], 'edit' => (int)$ck['id']];
                    ?>
                    <tr class="<?= (int)$ck['trangthai'] === 0 ? 'is-hidden' : '' ?>">
                        <td data-label="Chuyên khoa">
                            <div class="admin-specialty-identity">
                                <span class="admin-specialty-row-icon"><i class="fa <?= htmlspecialchars($rowIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
                                <div class="admin-specialty-copy">
                                    <strong><?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span title="<?= htmlspecialchars($description !== '' ? $description : 'Chưa có mô tả', ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($description !== '' ? $description : 'Chưa có mô tả', ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td data-label="Số bác sĩ">
                            <span class="admin-specialty-doctor-count"><?= (int)$ck['so_bacsi'] ?></span>
                        </td>
                        <td data-label="Trạng thái">
                            <?php if ((int)$ck['trangthai'] === 1): ?>
                            <span class="admin-specialty-status is-active"><i class="fa fa-circle-check" aria-hidden="true"></i> Hoạt động</span>
                            <?php else: ?>
                            <span class="admin-specialty-status is-hidden"><i class="fa fa-eye-slash" aria-hidden="true"></i> Đã ẩn</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Cập nhật lần cuối">
                            <?= $updatedTimestamp ? htmlspecialchars(date('d/m/Y H:i', $updatedTimestamp), ENT_QUOTES, 'UTF-8') : '—' ?>
                        </td>
                        <td data-label="Thao tác">
                            <div class="admin-specialty-actions">
                                <a href="?<?= htmlspecialchars(http_build_query($editQuery), ENT_QUOTES, 'UTF-8') ?>"
                                   class="admin-specialty-action is-edit"
                                   aria-label="Sửa <?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa fa-pen" aria-hidden="true"></i><span>Sửa</span>
                                </a>
                                <button type="button"
                                        class="admin-specialty-action <?= (int)$ck['trangthai'] === 1 ? 'is-hide' : 'is-show' ?>"
                                        data-toggle-specialty
                                        data-id="<?= (int)$ck['id'] ?>"
                                        data-name="<?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-doctors="<?= (int)$ck['so_bacsi'] ?>"
                                        data-target="<?= (int)$ck['trangthai'] === 1 ? 0 : 1 ?>"
                                        aria-label="<?= (int)$ck['trangthai'] === 1 ? 'Ẩn ' : 'Hiện ' ?><?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa <?= (int)$ck['trangthai'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>" aria-hidden="true"></i>
                                    <span><?= (int)$ck['trangthai'] === 1 ? 'Ẩn' : 'Hiện' ?></span>
                                </button>
                                <a href="<?= htmlspecialchars($doctorListUrl((int)$ck['id']), ENT_QUOTES, 'UTF-8') ?>"
                                   class="admin-specialty-action is-doctors"
                                   aria-label="Xem bác sĩ thuộc <?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa fa-user-doctor" aria-hidden="true"></i><span>Xem bác sĩ</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?= medbookAdminPaginationLinks($specialty_pagination, [
            'url' => 'admin/chuyen-khoa',
            'search' => $specialty_search,
            'status' => $specialty_status_filter,
            'sort' => $specialty_sort,
        ]) ?>
        <div class="admin-specialty-list-footer">
            Hiển thị <?= (int)$specialty_pagination['from'] ?>–<?= (int)$specialty_pagination['to'] ?>
            trong <?= (int)$specialty_count ?> chuyên khoa
        </div>
    </section>
</main>

<footer class="admin-specialty-footer">
    <span>MedBook · Không gian quản trị hệ thống</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>

<div class="admin-specialty-modal-backdrop" id="specialty-modal" <?= $show_modal ? '' : 'hidden' ?> aria-hidden="<?= $show_modal ? 'false' : 'true' ?>">
    <section class="admin-specialty-modal" role="dialog" aria-modal="true" aria-labelledby="specialty-modal-title">
        <header class="admin-specialty-modal-heading">
            <div>
                <span class="admin-specialty-modal-eyebrow">DANH MỤC CHUYÊN MÔN</span>
                <h2 id="specialty-modal-title"><?= $edit_id > 0 ? 'Sửa chuyên khoa' : 'Thêm chuyên khoa' ?></h2>
            </div>
            <button type="button" class="admin-specialty-icon-button" data-close-modal aria-label="Đóng cửa sổ">
                <i class="fa fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <?php if (!empty($form_errors['_form'])): ?>
        <p class="admin-specialty-form-error is-general" role="alert"><?= htmlspecialchars($form_errors['_form'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="POST" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" id="specialty-form" class="admin-specialty-form" novalidate
              data-original-status="<?= (int)$specialty_original_status ?>" data-doctor-count="<?= (int)$specialty_doctor_count ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="edit_id" value="<?= (int)$edit_id ?>">
            <input type="hidden" name="confirm_impact" value="0">
            <input type="hidden" name="return_search" value="<?= htmlspecialchars($specialty_search, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return_status" value="<?= htmlspecialchars($specialty_status_filter, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return_sort" value="<?= htmlspecialchars($specialty_sort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return_page" value="<?= (int)$specialty_pagination['page'] ?>">

            <div class="admin-specialty-form-grid">
                <label class="admin-specialty-field admin-specialty-field-name">
                    <span>Tên chuyên khoa <b>*</b></span>
                    <input type="text" name="ten" id="specialty-name" value="<?= htmlspecialchars($formData['ten'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required aria-describedby="error-ten" <?= !empty($form_errors['ten']) ? 'aria-invalid="true"' : '' ?>>
                    <small class="admin-specialty-field-error" id="error-ten"><?= htmlspecialchars($form_errors['ten'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                </label>
                <label class="admin-specialty-field admin-specialty-field-description">
                    <span>Mô tả ngắn <small>tối đa 200 ký tự</small></span>
                    <textarea name="mota" id="specialty-description" rows="2" maxlength="200" aria-describedby="error-mota specialty-description-count" <?= !empty($form_errors['mota']) ? 'aria-invalid="true"' : '' ?>><?= htmlspecialchars($formData['mota'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    <span class="admin-specialty-field-meta"><small class="admin-specialty-field-error" id="error-mota"><?= htmlspecialchars($form_errors['mota'] ?? '', ENT_QUOTES, 'UTF-8') ?></small><small id="specialty-description-count"></small></span>
                </label>

                <fieldset class="admin-specialty-field admin-specialty-icon-field">
                    <legend>Biểu tượng</legend>
                    <div class="admin-specialty-icon-picker">
                        <?php foreach ($specialty_icon_options as $icon): ?>
                        <button type="button"
                                class="admin-specialty-icon-choice<?= $selectedIcon === $icon ? ' is-selected' : '' ?>"
                                data-icon-choice="<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"
                                aria-label="Chọn biểu tượng <?= htmlspecialchars(str_replace('fa-', '', $icon), ENT_QUOTES, 'UTF-8') ?>"
                                aria-pressed="<?= $selectedIcon === $icon ? 'true' : 'false' ?>">
                            <i class="fa <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="icon" id="specialty-icon" value="<?= htmlspecialchars($selectedIcon, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="admin-specialty-icon-preview"><i class="fa <?= htmlspecialchars($selectedIcon, ENT_QUOTES, 'UTF-8') ?>" id="specialty-icon-preview" aria-hidden="true"></i> Xem trước</span>
                    <small class="admin-specialty-field-error" id="error-icon"><?= htmlspecialchars($form_errors['icon'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                </fieldset>

                <label class="admin-specialty-field">
                    <span>Bệnh lý thường gặp <small>mỗi dòng một ý</small></span>
                    <textarea name="benh_thuong_gap" rows="3" aria-describedby="error-benh_thuong_gap" <?= !empty($form_errors['benh_thuong_gap']) ? 'aria-invalid="true"' : '' ?>><?= htmlspecialchars($formData['benh_thuong_gap'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    <small class="admin-specialty-field-error" id="error-benh_thuong_gap"><?= htmlspecialchars($form_errors['benh_thuong_gap'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                </label>
                <label class="admin-specialty-field">
                    <span>Khi nào nên khám <small>mỗi dòng một ý</small></span>
                    <textarea name="khi_nao_nen_kham" rows="3" aria-describedby="error-khi_nao_nen_kham" <?= !empty($form_errors['khi_nao_nen_kham']) ? 'aria-invalid="true"' : '' ?>><?= htmlspecialchars($formData['khi_nao_nen_kham'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    <small class="admin-specialty-field-error" id="error-khi_nao_nen_kham"><?= htmlspecialchars($form_errors['khi_nao_nen_kham'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                </label>
                <label class="admin-specialty-field">
                    <span>Dịch vụ / thăm khám <small>mỗi dòng một ý</small></span>
                    <textarea name="dich_vu" rows="3" aria-describedby="error-dich_vu" <?= !empty($form_errors['dich_vu']) ? 'aria-invalid="true"' : '' ?>><?= htmlspecialchars($formData['dich_vu'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    <small class="admin-specialty-field-error" id="error-dich_vu"><?= htmlspecialchars($form_errors['dich_vu'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                </label>
                <label class="admin-specialty-field admin-specialty-field-status">
                    <span>Trạng thái</span>
                    <select name="trangthai" aria-describedby="error-trangthai" <?= !empty($form_errors['trangthai']) ? 'aria-invalid="true"' : '' ?>>
                        <option value="1" <?= (int)$formData['trangthai'] === 1 ? 'selected' : '' ?>>Hoạt động</option>
                        <option value="0" <?= (int)$formData['trangthai'] === 0 ? 'selected' : '' ?>>Đã ẩn</option>
                    </select>
                    <small class="admin-specialty-field-error" id="error-trangthai"><?= htmlspecialchars($form_errors['trangthai'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                </label>
            </div>
            <footer class="admin-specialty-modal-actions">
                <button type="button" class="admin-specialty-secondary" data-close-modal>Hủy</button>
                <button type="submit" class="admin-specialty-primary">
                    <i class="fa fa-floppy-disk" aria-hidden="true"></i> Lưu chuyên khoa
                </button>
            </footer>
        </form>
    </section>
</div>

<div class="admin-specialty-modal-backdrop" id="specialty-toggle-modal" hidden aria-hidden="true">
    <section class="admin-specialty-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="specialty-toggle-title" aria-describedby="specialty-toggle-description">
        <button type="button" class="admin-specialty-icon-button admin-specialty-confirm-close" data-close-toggle aria-label="Đóng cửa sổ"><i class="fa fa-xmark" aria-hidden="true"></i></button>
        <span class="admin-specialty-confirm-icon"><i class="fa fa-eye-slash" aria-hidden="true"></i></span>
        <h2 id="specialty-toggle-title">Xác nhận thay đổi trạng thái</h2>
        <p id="specialty-toggle-description"></p>
        <form method="POST" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" id="specialty-toggle-form">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="specialty_id" id="toggle-specialty-id">
            <input type="hidden" name="target_status" id="toggle-target-status">
            <input type="hidden" name="confirm_impact" value="1">
            <input type="hidden" name="return_search" value="<?= htmlspecialchars($specialty_search, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return_status" value="<?= htmlspecialchars($specialty_status_filter, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return_sort" value="<?= htmlspecialchars($specialty_sort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return_page" value="<?= (int)$specialty_pagination['page'] ?>">
            <div class="admin-specialty-confirm-actions">
                <button type="button" class="admin-specialty-secondary" data-close-toggle>Quay lại</button>
                <button type="submit" class="admin-specialty-primary" id="toggle-confirm-button">Xác nhận</button>
            </div>
        </form>
    </section>
</div>

<script>
(() => {
    const form = document.getElementById('specialty-form');
    const modal = document.getElementById('specialty-modal');
    const toggleModal = document.getElementById('specialty-toggle-modal');
    const toggleForm = document.getElementById('specialty-toggle-form');
    const existingNames = <?= $existingNamesJson ?: '[]' ?>;
    let currentEditId = <?= (int)$edit_id ?>;
    const description = document.getElementById('specialty-description');
    const descriptionCount = document.getElementById('specialty-description-count');
    let activeModal = null;
    let previousFocus = null;
    let pendingSaveConfirmation = false;

    const showModal = (element) => {
        previousFocus = document.activeElement;
        activeModal = element;
        element.hidden = false;
        element.setAttribute('aria-hidden', 'false');
        document.body.classList.add('admin-specialty-modal-open');
        const focusable = element.querySelector('input:not([type="hidden"]), button, select, textarea');
        if (focusable) focusable.focus();
    };

    const closeModal = (element) => {
        if (!element || element.hidden) return;
        if (element === toggleModal && pendingSaveConfirmation) pendingSaveConfirmation = false;
        element.hidden = true;
        element.setAttribute('aria-hidden', 'true');
        if (activeModal === element) activeModal = null;
        if (!document.querySelector('.admin-specialty-modal-backdrop:not([hidden])')) {
            document.body.classList.remove('admin-specialty-modal-open');
        }
        if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
        if (element === modal) {
            const url = new URL(window.location.href);
            url.searchParams.delete('edit');
            window.history.replaceState({}, '', url);
        }
    };

    const clearErrors = () => {
        form.querySelectorAll('.admin-specialty-field-error').forEach((item) => { item.textContent = ''; });
        form.querySelectorAll('[aria-invalid="true"]').forEach((item) => item.removeAttribute('aria-invalid'));
        const generalError = modal.querySelector('.admin-specialty-form-error.is-general');
        if (generalError) generalError.remove();
    };

    const setError = (field, message) => {
        const target = document.getElementById(`error-${field}`);
        const input = form.elements.namedItem(field);
        if (target) target.textContent = message;
        if (input && input.setAttribute) input.setAttribute('aria-invalid', 'true');
    };

    const updateDescriptionCount = () => {
        if (description && descriptionCount) {
            descriptionCount.textContent = `${Array.from(description.value).length}/200`;
        }
    };

    document.querySelectorAll('[data-open-create]').forEach((button) => {
        button.addEventListener('click', () => {
            form.reset();
            clearErrors();
            form.elements.namedItem('ten').value = '';
            description.value = '';
            form.elements.namedItem('benh_thuong_gap').value = '';
            form.elements.namedItem('khi_nao_nen_kham').value = '';
            form.elements.namedItem('dich_vu').value = '';
            form.elements.namedItem('edit_id').value = '0';
            currentEditId = 0;
            form.dataset.originalStatus = '1';
            form.dataset.doctorCount = '0';
            form.elements.namedItem('icon').value = 'fa-stethoscope';
            form.elements.namedItem('trangthai').value = '1';
            document.querySelectorAll('[data-icon-choice]').forEach((choice) => {
                const selected = choice.dataset.iconChoice === 'fa-stethoscope';
                choice.classList.toggle('is-selected', selected);
                choice.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
            document.getElementById('specialty-icon-preview').className = 'fa fa-stethoscope';
            document.getElementById('specialty-modal-title').textContent = 'Thêm chuyên khoa';
            updateDescriptionCount();
            showModal(modal);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((button) => {
        button.addEventListener('click', () => closeModal(modal));
    });
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal(modal);
    });

    document.querySelectorAll('[data-icon-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            const icon = button.dataset.iconChoice;
            form.elements.namedItem('icon').value = icon;
            document.getElementById('specialty-icon-preview').className = `fa ${icon}`;
            document.querySelectorAll('[data-icon-choice]').forEach((choice) => {
                const selected = choice === button;
                choice.classList.toggle('is-selected', selected);
                choice.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
            const error = document.getElementById('error-icon');
            if (error) error.textContent = '';
            form.elements.namedItem('icon').removeAttribute('aria-invalid');
        });
    });

    if (description) description.addEventListener('input', updateDescriptionCount);
    updateDescriptionCount();

    form.addEventListener('submit', (event) => {
        clearErrors();
        const name = form.elements.namedItem('ten').value.trim();
        const shortDescription = description.value.trim();
        const icon = form.elements.namedItem('icon').value;
        const errors = [];
        if (!name) {
            setError('ten', 'Vui lòng nhập tên chuyên khoa.');
            errors.push('ten');
        } else if (Array.from(name).length > 100) {
            setError('ten', 'Tên chuyên khoa không được vượt quá 100 ký tự.');
            errors.push('ten');
        } else {
            const normalizedName = name.toLocaleLowerCase('vi');
            const duplicate = existingNames.some((item) =>
                Number(item.id) !== currentEditId
                && String(item.ten).trim().toLocaleLowerCase('vi') === normalizedName
            );
            if (duplicate) {
                setError('ten', 'Tên chuyên khoa này đã tồn tại.');
                errors.push('ten');
            }
        }
        if (Array.from(shortDescription).length > 200) {
            setError('mota', 'Mô tả không được vượt quá 200 ký tự.');
            errors.push('mota');
        }
        if (!icon) {
            setError('icon', 'Vui lòng chọn một biểu tượng.');
            errors.push('icon');
        }
        if (errors.length) {
            event.preventDefault();
            const first = errors[0] === 'icon'
                ? form.querySelector('[data-icon-choice]')
                : form.elements.namedItem(errors[0]);
            if (first && first.focus) first.focus();
            return;
        }

        const targetStatus = form.elements.namedItem('trangthai').value;
        const affectedDoctorCount = Number(form.dataset.doctorCount);
        if (
            Number(form.dataset.originalStatus) === 1
            && targetStatus === '0'
            && affectedDoctorCount > 0
            && form.elements.namedItem('confirm_impact').value !== '1'
        ) {
            event.preventDefault();
            pendingSaveConfirmation = true;
            document.getElementById('specialty-toggle-title').textContent = 'Xác nhận ẩn chuyên khoa';
            document.getElementById('specialty-toggle-description').textContent =
                `Ẩn chuyên khoa này sẽ ảnh hưởng đến ${affectedDoctorCount} bác sĩ. Chuyên khoa sẽ không còn hiển thị trong danh sách đặt khám.`;
            document.getElementById('toggle-confirm-button').textContent = 'Xác nhận ẩn';
            showModal(toggleModal);
        }
    });

    document.querySelectorAll('[data-toggle-specialty]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = Number(button.dataset.target);
            const name = button.dataset.name;
            const doctorCount = Number(button.dataset.doctors);
            document.getElementById('toggle-specialty-id').value = button.dataset.id;
            document.getElementById('toggle-target-status').value = String(target);
            document.getElementById('specialty-toggle-title').textContent = target === 0 ? 'Ẩn chuyên khoa?' : 'Hiện chuyên khoa?';
            document.getElementById('specialty-toggle-description').textContent = target === 0 && doctorCount > 0
                ? `Chuyên khoa “${name}” hiện có ${doctorCount} bác sĩ. Khi ẩn, chuyên khoa sẽ không còn hiển thị trong danh sách đặt khám.`
                : target === 0
                    ? `Bạn có chắc muốn ẩn chuyên khoa “${name}”?`
                    : `Bạn có chắc muốn hiển thị lại chuyên khoa “${name}”?`;
            document.getElementById('toggle-confirm-button').textContent = target === 0 ? 'Ẩn chuyên khoa' : 'Hiện chuyên khoa';
            showModal(toggleModal);
        });
    });

    document.querySelectorAll('[data-close-toggle]').forEach((button) => {
        button.addEventListener('click', () => closeModal(toggleModal));
    });
    toggleForm.addEventListener('submit', (event) => {
        if (!pendingSaveConfirmation) return;
        event.preventDefault();
        form.elements.namedItem('confirm_impact').value = '1';
        pendingSaveConfirmation = false;
        closeModal(toggleModal);
        form.requestSubmit();
    });
    toggleModal.addEventListener('click', (event) => {
        if (event.target === toggleModal) closeModal(toggleModal);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && activeModal) closeModal(activeModal);
    });

    document.querySelectorAll('[data-dismiss-toast]').forEach((button) => {
        button.addEventListener('click', () => button.closest('.admin-specialty-toast').remove());
    });

    if (<?= $show_modal ? 'true' : 'false' ?>) showModal(modal);
    if (<?= $show_impact_confirmation ? 'true' : 'false' ?>) {
        pendingSaveConfirmation = true;
        document.getElementById('specialty-toggle-title').textContent = 'Xác nhận ẩn chuyên khoa';
        document.getElementById('specialty-toggle-description').textContent =
            <?= json_encode($impact_confirmation_message, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        document.getElementById('toggle-confirm-button').textContent = 'Xác nhận ẩn';
        showModal(toggleModal);
    }
})();
</script>
</body>
</html>
