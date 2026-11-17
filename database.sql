-- ============================================
-- DATABASE: kham_benh
-- Website Đặt Lịch Khám Bệnh & Tư Vấn Y Tế Trực Tuyến
-- ============================================

CREATE DATABASE IF NOT EXISTS kham_benh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kham_benh;

-- ============================================
-- BẢNG USERS (Tất cả người dùng)
-- role: 'benhnhan' | 'bacsi' | 'admin'
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    fullname VARCHAR(200) NOT NULL,
    phone VARCHAR(20),
    gender ENUM('Nam','Nữ','Khác') DEFAULT 'Nam',
    ngaysinh DATE,
    diachi TEXT,
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('benhnhan','bacsi','admin') DEFAULT 'benhnhan',
    trangthai ENUM('hoatdong','khoa') DEFAULT 'hoatdong',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG CHUYÊN KHOA
-- ============================================
CREATE TABLE IF NOT EXISTS chuyenkhoa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten VARCHAR(200) NOT NULL,
    mota TEXT,
    icon VARCHAR(100) DEFAULT 'fa-stethoscope',
    trangthai TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG BÁC SĨ (thêm thông tin chuyên biệt)
-- ============================================
CREATE TABLE IF NOT EXISTS bacsi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    id_chuyenkhoa INT,
    hoc_vi VARCHAR(100),
    noi_cong_tac VARCHAR(255),
    kinh_nghiem INT DEFAULT 0 COMMENT 'Số năm kinh nghiệm',
    gia_kham DECIMAL(12,0) DEFAULT 0,
    mo_ta TEXT,
    chung_chi VARCHAR(255) COMMENT 'Đường dẫn file chứng chỉ',
    xac_thuc ENUM('cho_duyet','da_xac_thuc','tu_choi') DEFAULT 'cho_duyet',
    diem_danh_gia DECIMAL(3,1) DEFAULT 0,
    so_luot_kham INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_chuyenkhoa) REFERENCES chuyenkhoa(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG KHUNG GIỜ LÀM VIỆC CỦA BÁC SĨ
-- ============================================
CREATE TABLE IF NOT EXISTS khunggio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_bacsi INT NOT NULL,
    thu_trong_tuan ENUM('2','3','4','5','6','7','CN') NOT NULL,
    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,
    loai ENUM('tai_phong','truc_tuyen') DEFAULT 'tai_phong',
    so_slot INT DEFAULT 10 COMMENT 'Số bệnh nhân tối đa mỗi khung giờ',
    trangthai TINYINT(1) DEFAULT 1,
    FOREIGN KEY (id_bacsi) REFERENCES bacsi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG LỊCH HẸN
-- ============================================
CREATE TABLE IF NOT EXISTS lichhen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ma_lichhen VARCHAR(20) NOT NULL UNIQUE,
    id_benhnhan INT NOT NULL,
    id_bacsi INT NOT NULL,
    ngay_kham DATE NOT NULL,
    gio_kham TIME NOT NULL,
    loai_kham ENUM('tai_phong','truc_tuyen') DEFAULT 'tai_phong',
    trieu_chung TEXT,
    ghi_chu TEXT,
    trangthai ENUM('cho_xac_nhan','da_xac_nhan','da_huy','hoan_thanh') DEFAULT 'cho_xac_nhan',
    ly_do_huy TEXT,
    link_video VARCHAR(500) COMMENT 'Link phòng gọi video',
    phi_kham DECIMAL(12,0) DEFAULT 0,
    thanh_toan ENUM('chua_thanh_toan','da_thanh_toan','hoan_tien') DEFAULT 'chua_thanh_toan',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_benhnhan) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_bacsi) REFERENCES bacsi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG ĐƠN THUỐC / HỒ SƠ BỆNH ÁN
-- ============================================
CREATE TABLE IF NOT EXISTS hoso_benhan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_lichhen INT NOT NULL,
    id_benhnhan INT NOT NULL,
    id_bacsi INT NOT NULL,
    chan_doan TEXT,
    don_thuoc TEXT COMMENT 'JSON chứa danh sách thuốc',
    loi_khuyen TEXT,
    ket_qua_xet_nghiem TEXT,
    tai_kham_sau INT COMMENT 'Tái khám sau X ngày',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_lichhen) REFERENCES lichhen(id) ON DELETE CASCADE,
    FOREIGN KEY (id_benhnhan) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_bacsi) REFERENCES bacsi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG THANH TOÁN
-- ============================================
CREATE TABLE IF NOT EXISTS thanhtoan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_lichhen INT NOT NULL,
    id_benhnhan INT NOT NULL,
    so_tien DECIMAL(12,0) NOT NULL,
    phuong_thuc ENUM('tien_mat','chuyen_khoan','gia_lap','momo','vnpay','zalopay','viettelpay') DEFAULT 'tien_mat',
    ma_giao_dich VARCHAR(100),
    trang_thai ENUM('cho_xu_ly','thanh_cong','that_bai','hoan_tien') DEFAULT 'cho_xu_ly',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_lichhen) REFERENCES lichhen(id) ON DELETE CASCADE,
    FOREIGN KEY (id_benhnhan) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG ĐÁNH GIÁ BÁC SĨ
-- ============================================
CREATE TABLE IF NOT EXISTS danhgia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_lichhen INT NOT NULL,
    id_benhnhan INT NOT NULL,
    id_bacsi INT NOT NULL,
    so_sao INT CHECK (so_sao BETWEEN 1 AND 5),
    nhan_xet TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_lichhen) REFERENCES lichhen(id) ON DELETE CASCADE,
    FOREIGN KEY (id_benhnhan) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_bacsi) REFERENCES bacsi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- DỮ LIỆU MẪU
-- ============================================

-- Admin mặc định (password: admin123)
INSERT INTO users (username, password, email, fullname, phone, role) VALUES
('admin', MD5('admin123'), 'admin@khambenh.vn', 'Quản trị viên', '0909000000', 'admin');

-- Bệnh nhân mẫu (password: 123456)
INSERT INTO users (username, password, email, fullname, phone, gender, ngaysinh, role) VALUES
('benhnhan1', MD5('123456'), 'nguyenvana@gmail.com', 'Nguyễn Văn A', '0912345678', 'Nam', '1990-05-15', 'benhnhan'),
('benhnhan2', MD5('123456'), 'tranthib@gmail.com', 'Trần Thị B', '0923456789', 'Nữ', '1995-08-20', 'benhnhan');

-- Bác sĩ mẫu (password: 123456)
INSERT INTO users (username, password, email, fullname, phone, gender, role) VALUES
('bacsi1', MD5('123456'), 'bs.nguyenvanc@benhvien.vn', 'BS. Nguyễn Văn C', '0934567890', 'Nam', 'bacsi'),
('bacsi2', MD5('123456'), 'bs.lethid@benhvien.vn', 'BS. Lê Thị D', '0945678901', 'Nữ', 'bacsi'),
('bacsi3', MD5('123456'), 'bs.phamvane@benhvien.vn', 'BS. Phạm Văn E', '0956789012', 'Nam', 'bacsi');

-- Chuyên khoa mẫu
INSERT INTO chuyenkhoa (ten, mota, icon) VALUES
('Nội khoa', 'Khám và điều trị các bệnh nội khoa tổng quát', 'fa-heart-pulse'),
('Nhi khoa', 'Chăm sóc sức khỏe trẻ em từ sơ sinh đến 16 tuổi', 'fa-baby'),
('Tim mạch', 'Chẩn đoán và điều trị bệnh tim mạch', 'fa-heart'),
('Da liễu', 'Khám và điều trị các bệnh về da', 'fa-hand-dots'),
('Thần kinh', 'Khám và điều trị bệnh thần kinh', 'fa-brain'),
('Mắt', 'Khám và điều trị bệnh về mắt', 'fa-eye'),
('Tai mũi họng', 'Khám tai mũi họng', 'fa-ear-listen'),
('Răng hàm mặt', 'Khám và điều trị răng hàm mặt', 'fa-tooth'),
('Sản phụ khoa', 'Chăm sóc sức khỏe phụ nữ và thai sản', 'fa-venus'),
('Cơ xương khớp', 'Khám và điều trị bệnh cơ xương khớp', 'fa-bone');

-- Thông tin bác sĩ mẫu
INSERT INTO bacsi (user_id, id_chuyenkhoa, hoc_vi, noi_cong_tac, kinh_nghiem, gia_kham, mo_ta, xac_thuc, diem_danh_gia, so_luot_kham) VALUES
(4, 1, 'Tiến sĩ Y khoa', 'Bệnh viện Đa khoa Trà Vinh', 12, 300000, 'Bác sĩ chuyên khoa Nội với hơn 12 năm kinh nghiệm, đặc biệt trong điều trị bệnh đái tháo đường và tăng huyết áp.', 'da_xac_thuc', 4.8, 245),
(5, 3, 'Thạc sĩ Y khoa', 'Bệnh viện Tim Cần Thơ', 8, 500000, 'Chuyên gia tim mạch với kinh nghiệm 8 năm, thực hiện nhiều ca can thiệp tim mạch thành công.', 'da_xac_thuc', 4.9, 312),
(6, 5, 'Bác sĩ chuyên khoa II', 'Bệnh viện Đa khoa Vĩnh Long', 15, 400000, 'Bác sĩ thần kinh giàu kinh nghiệm, chuyên điều trị đau đầu, đột quỵ và các rối loạn thần kinh.', 'da_xac_thuc', 4.7, 189);

-- Khung giờ làm việc mẫu
INSERT INTO khunggio (id_bacsi, thu_trong_tuan, gio_bat_dau, gio_ket_thuc, loai, so_slot) VALUES
(1, '2', '08:00', '11:30', 'tai_phong', 10),
(1, '2', '14:00', '17:00', 'truc_tuyen', 8),
(1, '4', '08:00', '11:30', 'tai_phong', 10),
(1, '6', '08:00', '11:30', 'tai_phong', 10),
(2, '3', '08:00', '11:30', 'tai_phong', 8),
(2, '3', '14:00', '17:00', 'truc_tuyen', 6),
(2, '5', '08:00', '11:30', 'tai_phong', 8),
(3, '2', '14:00', '17:00', 'truc_tuyen', 10),
(3, '4', '08:00', '11:30', 'tai_phong', 10),
(3, '6', '14:00', '17:00', 'truc_tuyen', 8);
