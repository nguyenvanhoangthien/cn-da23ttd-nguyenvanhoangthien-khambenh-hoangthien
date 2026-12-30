<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Khung giờ làm việc - Bác sĩ</title>
    <link rel="stylesheet" href="/CN/style.css?v=32" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include __DIR__ . '/../../../bacsi/includes/navbar.php'; ?>

<main class="page-shell role-page doctor-schedule-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">QUẢN LÝ LỊCH LÀM VIỆC</p>
            <h2 class="page-title">Khung giờ làm việc</h2>
            <p class="page-subtitle">Thiết lập thời gian khám và giới hạn tiếp nhận để bệnh nhân dễ dàng đặt lịch.</p>
        </div>
    </div>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= htmlspecialchars($msg_type, ENT_QUOTES, 'UTF-8') ?>"><i class="fa fa-circle-check"></i> <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'sua_ok'): ?>
    <div class="alert alert-success"><i class="fa fa-circle-check"></i> Đã cập nhật khung giờ.</div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'xoa_ok'): ?>
    <div class="alert alert-info"><i class="fa fa-trash"></i> Đã xóa khung giờ.</div>
    <?php endif; ?>

    <div class="stats-grid stats-grid--three doctor-schedule-stats">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="fa fa-clock"></i></div>
            <h3><?= (int)$schedule_summary['total'] ?></h3>
            <p>Khung giờ đã tạo</p>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="fa fa-calendar-check"></i></div>
            <h3><?= (int)$schedule_summary['days'] ?></h3>
            <p>Ngày đã thiết lập</p>
        </div>
        <div class="stat-card red">
            <div class="stat-icon"><i class="fa fa-users"></i></div>
            <h3><?= (int)$schedule_summary['max_slots'] ?></h3>
            <p>Số lượt tối đa / khung</p>
        </div>
    </div>

    <div class="doctor-schedule-layout">
        <section class="doctor-schedule-form-card">
            <header class="doctor-schedule-card-heading">
                <h3><?= $requested_edit_id > 0 && $editing_schedule ? 'Sửa khung giờ' : 'Thêm khung giờ' ?></h3>
                <p>Mỗi lần thêm sẽ tạo một ca riêng; có thể thêm nhiều ca trong cùng một ngày.</p>
            </header>
            <form method="POST" action="khung-gio.php" class="doctor-schedule-form">
                <input type="hidden" name="id_khunggio" value="<?= $requested_edit_id > 0 && $editing_schedule ? $requested_edit_id : '' ?>">
                <div class="form-group">
                    <label class="form-label" for="schedule-day">Thứ trong tuần</label>
                    <select class="form-control" name="thu" id="schedule-day" required>
                        <?php foreach ($thu_map as $val => $label): ?>
                        <option value="<?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?>" <?= $form_schedule['thu'] === $val ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="doctor-schedule-time-fields">
                    <div class="form-group">
                        <label class="form-label" for="schedule-start">Giờ bắt đầu</label>
                        <input type="time" class="form-control" name="gio_bat_dau" id="schedule-start" value="<?= htmlspecialchars($form_schedule['gio_bat_dau'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="schedule-end">Giờ kết thúc</label>
                        <input type="time" class="form-control" name="gio_ket_thuc" id="schedule-end" value="<?= htmlspecialchars($form_schedule['gio_ket_thuc'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="schedule-type">Hình thức</label>
                    <select class="form-control" name="loai" id="schedule-type">
                        <option value="tai_phong" <?= $form_schedule['loai'] === 'tai_phong' ? 'selected' : '' ?>>Tại phòng khám</option>
                        <option value="truc_tuyen" <?= $form_schedule['loai'] === 'truc_tuyen' ? 'selected' : '' ?>>Trực tuyến (Video)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="schedule-slots">Số lượt tối đa</label>
                    <input type="number" class="form-control" name="so_slot" id="schedule-slots" value="<?= (int)$form_schedule['so_slot'] ?>" min="1" max="50" required>
                    <small class="doctor-schedule-helper">Giới hạn số lượt tiếp nhận trong khung giờ.</small>
                </div>
                <button type="submit" class="btn btn-primary doctor-schedule-submit">
                    <i class="fa <?= $requested_edit_id > 0 && $editing_schedule ? 'fa-floppy-disk' : 'fa-plus' ?>"></i>
                    <?= $requested_edit_id > 0 && $editing_schedule ? 'Lưu thay đổi' : 'Thêm khung giờ' ?>
                </button>
                <?php if ($requested_edit_id > 0 && $editing_schedule): ?>
                <a href="khung-gio.php" class="doctor-schedule-cancel-edit">Hủy sửa</a>
                <?php endif; ?>
            </form>
        </section>

        <div class="doctor-schedule-side">
            <section class="doctor-schedule-list-card">
                <header class="doctor-schedule-list-heading">
                    <h3>Danh sách khung giờ</h3>
                    <span><?= count($schedule_rows) ?> khung giờ</span>
                </header>
                <?php if (count($schedule_rows) === 0): ?>
                <div class="doctor-schedule-list-empty">
                    <span><i class="fa fa-clock"></i></span>
                    <p>Chưa có khung giờ nào. Hãy thêm khung giờ làm việc.</p>
                </div>
                <?php else: ?>
                <div class="doctor-schedule-table-wrap">
                    <table class="table doctor-schedule-table">
                        <thead>
                            <tr>
                                <th>Thứ</th>
                                <th>Giờ khám</th>
                                <th>Hình thức</th>
                                <th>Số lượt tối đa</th>
                                <th><span class="visually-hidden">Thao tác</span></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($schedule_rows as $kg): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($thu_map[$kg['thu_trong_tuan']] ?? $kg['thu_trong_tuan'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td class="doctor-schedule-time"><?= date('H:i', strtotime($kg['gio_bat_dau'])) ?> – <?= date('H:i', strtotime($kg['gio_ket_thuc'])) ?></td>
                                <td>
                                    <?php if ($kg['loai'] === 'truc_tuyen'): ?>
                                    <span class="doctor-schedule-type is-online"><i class="fa fa-video"></i> Trực tuyến</span>
                                    <?php else: ?>
                                    <span class="doctor-schedule-type"><i class="fa fa-hospital"></i> Tại phòng</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$kg['so_slot'] ?></td>
                                <td>
                                    <div class="doctor-schedule-actions">
                                        <a href="?sua=<?= (int)$kg['id'] ?>" class="doctor-schedule-edit"
                                           aria-label="Sửa khung giờ <?= htmlspecialchars($thu_map[$kg['thu_trong_tuan']] ?? $kg['thu_trong_tuan'], ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="fa fa-pen"></i><span>Sửa</span>
                                        </a>
                                        <a href="?xoa=<?= (int)$kg['id'] ?>" class="doctor-schedule-delete"
                                           aria-label="Xóa khung giờ <?= htmlspecialchars($thu_map[$kg['thu_trong_tuan']] ?? $kg['thu_trong_tuan'], ENT_QUOTES, 'UTF-8') ?>"
                                           onclick="return confirm('Xóa khung giờ này?')">
                                            <i class="fa fa-trash"></i><span>Xóa</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="doctor-schedule-list-footer">Hiển thị <?= count($schedule_rows) ?> khung giờ đã thiết lập</div>
                <?php endif; ?>
            </section>

            <section class="doctor-weekly-card">
                <header>
                    <h3>Tổng quan tuần</h3>
                    <p>Theo các khung giờ làm việc đã thiết lập.</p>
                </header>
                <div class="doctor-weekly-grid">
                    <?php foreach ($weekday_short_map as $day_key => $day_label):
                        $day_slots = $weekly_schedule[$day_key];
                        $day_capacity = array_sum(array_map(function ($slot) {
                            return (int)$slot['so_slot'];
                        }, $day_slots));
                    ?>
                    <article class="doctor-weekday<?= empty($day_slots) ? ' is-empty' : '' ?>">
                        <h4><?= htmlspecialchars($day_label, ENT_QUOTES, 'UTF-8') ?></h4>
                        <?php if (!empty($day_slots)): ?>
                        <div class="doctor-weekday-shifts">
                            <?php foreach ($day_slots as $day_slot): ?>
                            <span class="doctor-weekday-time">
                                <?= date('H:i', strtotime($day_slot['gio_bat_dau'])) ?>–<?= date('H:i', strtotime($day_slot['gio_ket_thuc'])) ?>
                                <small><?= $day_slot['loai'] === 'truc_tuyen' ? 'Video' : 'Tại phòng' ?></small>
                            </span>
                            <?php endforeach; ?>
                        </div>
                        <span class="doctor-weekday-capacity"><?= $day_capacity ?> lượt tối đa</span>
                        <?php else: ?>
                        <p class="doctor-weekday-empty">Chưa có<br>khung giờ</p>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <aside class="doctor-schedule-note">
                <i class="fa fa-circle-info"></i>
                <p>Số lượt tối đa là giới hạn tiếp nhận, không phải số chỗ còn trống.</p>
            </aside>
        </div>
    </div>
</main>

<footer class="doctor-schedule-footer">
    <span>MedBook · Không gian làm việc của bác sĩ</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
