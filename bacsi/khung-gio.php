<?php
require_once 'check_bacsi.php';
require_once '../ketnoi.php';

$user_id = $_SESSION['user_id'];
$bacsi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM bacsi WHERE user_id=$user_id"));
$id_bacsi = $bacsi['id'];

$msg = '';
$msg_type = '';
$form_schedule = [
    'thu' => '2',
    'gio_bat_dau' => '08:00',
    'gio_ket_thuc' => '11:30',
    'loai' => 'tai_phong',
    'so_slot' => 10,
];
$requested_edit_id = 0;
$editing_schedule = null;
$edit_id_value = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['id_khunggio'] ?? '')
    : ($_GET['sua'] ?? '');
if (is_string($edit_id_value) && ctype_digit($edit_id_value) && (int)$edit_id_value > 0) {
    $requested_edit_id = (int)$edit_id_value;
    $editing_schedule_result = mysqli_query(
        $conn,
        "SELECT * FROM khunggio WHERE id=$requested_edit_id AND id_bacsi=$id_bacsi LIMIT 1"
    );
    if ($editing_schedule_result !== false) {
        $editing_schedule = mysqli_fetch_assoc($editing_schedule_result);
    }

    if (!$editing_schedule) {
        $msg = 'Không tìm thấy khung giờ cần sửa.';
        $msg_type = 'danger';
    } else {
        $form_schedule = [
            'thu' => $editing_schedule['thu_trong_tuan'],
            'gio_bat_dau' => substr($editing_schedule['gio_bat_dau'], 0, 5),
            'gio_ket_thuc' => substr($editing_schedule['gio_ket_thuc'], 0, 5),
            'loai' => $editing_schedule['loai'],
            'so_slot' => (int)$editing_schedule['so_slot'],
        ];
    }
}

// Xóa khung giờ
if (isset($_GET['xoa']) && is_numeric($_GET['xoa'])) {
    mysqli_query($conn, "DELETE FROM khunggio WHERE id={$_GET['xoa']} AND id_bacsi=$id_bacsi");
    header("Location: khung-gio.php?msg=xoa_ok");
    exit();
}

// Thêm khung giờ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $thu = is_string($_POST['thu'] ?? null) ? $_POST['thu'] : '';
    $gio_bat_dau = is_string($_POST['gio_bat_dau'] ?? null) ? $_POST['gio_bat_dau'] : '';
    $gio_ket_thuc = is_string($_POST['gio_ket_thuc'] ?? null) ? $_POST['gio_ket_thuc'] : '';
    $loai = is_string($_POST['loai'] ?? null) ? $_POST['loai'] : '';
    $so_slot = is_numeric($_POST['so_slot'] ?? null) ? (int)$_POST['so_slot'] : 0;
    $form_schedule = [
        'thu' => $thu,
        'gio_bat_dau' => $gio_bat_dau,
        'gio_ket_thuc' => $gio_ket_thuc,
        'loai' => $loai,
        'so_slot' => $so_slot,
    ];
    $valid_weekdays = ['2','3','4','5','6','7','CN'];
    $valid_time = '/^(?:[01]\d|2[0-3]):[0-5]\d$/';

    if ($requested_edit_id > 0 && !$editing_schedule) {
        $msg = 'Bạn không có quyền sửa khung giờ này.';
        $msg_type = 'danger';
    } elseif (
        !in_array($thu, $valid_weekdays, true)
        || !preg_match($valid_time, $gio_bat_dau)
        || !preg_match($valid_time, $gio_ket_thuc)
        || $gio_bat_dau >= $gio_ket_thuc
        || (strtotime('1970-01-01 ' . $gio_ket_thuc) - strtotime('1970-01-01 ' . $gio_bat_dau)) < 3600
        || !in_array($loai, ['tai_phong','truc_tuyen'], true)
        || $so_slot < 1
        || $so_slot > 50
    ) {
        $msg = 'Thông tin ca khám không hợp lệ. Ca khám phải dài ít nhất 1 tiếng và có ngày, giờ, số lượt hợp lệ.';
        $msg_type = 'danger';
    } else {
        $thu_sql = mysqli_real_escape_string($conn, $thu);
        $start_sql = mysqli_real_escape_string($conn, $gio_bat_dau . ':00');
        $end_sql = mysqli_real_escape_string($conn, $gio_ket_thuc . ':00');
        $loai_sql = mysqli_real_escape_string($conn, $loai);
        $overlap = mysqli_query($conn, "SELECT id FROM khunggio
            WHERE id_bacsi=$id_bacsi AND thu_trong_tuan='$thu_sql' AND trangthai=1
            AND id <> $requested_edit_id
            AND '$start_sql' < gio_ket_thuc AND '$end_sql' > gio_bat_dau
            LIMIT 1");

        if ($overlap === false) {
            $msg = 'Không thể kiểm tra lịch hiện tại: ' . mysqli_error($conn);
            $msg_type = 'danger';
        } elseif (mysqli_num_rows($overlap) > 0) {
            $msg = 'Ca giờ này bị trùng với ca đã có trong ngày. Vui lòng chọn khung giờ không chồng lấn.';
            $msg_type = 'danger';
        } else {
            $sql = $requested_edit_id > 0
                ? "UPDATE khunggio
                   SET thu_trong_tuan='$thu_sql', gio_bat_dau='$start_sql',
                       gio_ket_thuc='$end_sql', loai='$loai_sql', so_slot=$so_slot
                   WHERE id=$requested_edit_id AND id_bacsi=$id_bacsi"
                : "INSERT INTO khunggio (id_bacsi, thu_trong_tuan, gio_bat_dau, gio_ket_thuc, loai, so_slot)
                   VALUES ($id_bacsi, '$thu_sql', '$start_sql', '$end_sql', '$loai_sql', $so_slot)";

            if (mysqli_query($conn, $sql)) {
                if ($requested_edit_id > 0) {
                    header("Location: khung-gio.php?msg=sua_ok");
                    exit();
                }
                $msg = 'Đã thêm khung giờ thành công!';
                $msg_type = 'success';
            } else {
                $msg = 'Lỗi: ' . mysqli_error($conn);
                $msg_type = 'danger';
            }
        }
    }
}

$thu_map = ['2'=>'Thứ 2','3'=>'Thứ 3','4'=>'Thứ 4','5'=>'Thứ 5','6'=>'Thứ 6','7'=>'Thứ 7','CN'=>'Chủ nhật'];
$weekday_short_map = ['2'=>'Thứ 2','3'=>'Thứ 3','4'=>'Thứ 4','5'=>'Thứ 5','6'=>'Thứ 6','7'=>'Thứ 7','CN'=>'CN'];
$khunggio_list = mysqli_query($conn, "SELECT * FROM khunggio WHERE id_bacsi=$id_bacsi ORDER BY thu_trong_tuan, gio_bat_dau");
$schedule_rows = [];
$weekly_schedule = array_fill_keys(array_keys($thu_map), []);
while ($schedule_row = mysqli_fetch_assoc($khunggio_list)) {
    $schedule_rows[] = $schedule_row;
    if (isset($weekly_schedule[$schedule_row['thu_trong_tuan']])) {
        $weekly_schedule[$schedule_row['thu_trong_tuan']][] = $schedule_row;
    }
}
$schedule_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total,
    COUNT(DISTINCT thu_trong_tuan) AS days,
    COALESCE(MAX(so_slot), 0) AS max_slots
    FROM khunggio WHERE id_bacsi=$id_bacsi"));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Khung giờ làm việc - Bác sĩ</title>
    <link rel="stylesheet" href="/CN/style.css?v=19" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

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
