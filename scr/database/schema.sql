-- ============================================
-- Select the target database in phpMyAdmin before importing this schema.
-- Website Đặt Lịch Khám Bệnh & Tư Vấn Y Tế Trực Tuyến
-- ============================================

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
    mo_ta TEXT,
    benh_thuong_gap TEXT,
    khi_nao_nen_kham TEXT,
    dich_vu TEXT,
    icon VARCHAR(100) DEFAULT 'fa-stethoscope',
    trangthai TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL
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
    trangthai ENUM('cho_thanh_toan','cho_xac_nhan','da_xac_nhan','da_huy','hoan_thanh') DEFAULT 'cho_thanh_toan',
    ly_do_huy TEXT,
    nguoi_huy ENUM('benhnhan','bacsi','admin','system') DEFAULT NULL,
    huy_luc DATETIME DEFAULT NULL,
    link_video VARCHAR(500) COMMENT 'Link phòng gọi video',
    phi_kham DECIMAL(12,0) DEFAULT 0,
    thanh_toan ENUM('chua_thanh_toan','da_thanh_toan','cho_hoan_tien','hoan_tien') DEFAULT 'chua_thanh_toan',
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
    phuong_thuc ENUM('tien_mat','chuyen_khoan','gia_lap','momo','vnpay','zalopay','viettelpay','qr_ngan_hang','vnpay_sandbox') DEFAULT 'tien_mat',
    moi_truong ENUM('thuc','thu_nghiem') NOT NULL DEFAULT 'thuc',
    ma_giao_dich VARCHAR(100),
    ma_giao_dich_ngan_hang VARCHAR(100),
    ma_tham_chieu_cong_thanh_toan VARCHAR(100),
    vnp_create_date CHAR(14),
    vnp_querydr_last_at DATETIME,
    xac_nhan_boi INT,
    xac_nhan_luc DATETIME,
    ly_do_tu_choi TEXT,
    het_han_luc DATETIME,
    trang_thai ENUM('cho_xu_ly','thanh_cong','that_bai','het_han','cho_hoan_tien','hoan_tien') DEFAULT 'cho_xu_ly',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_thanhtoan_ma_giao_dich (ma_giao_dich),
    UNIQUE KEY uq_thanhtoan_ma_tham_chieu (ma_tham_chieu_cong_thanh_toan),
    FOREIGN KEY (id_lichhen) REFERENCES lichhen(id) ON DELETE CASCADE,
    FOREIGN KEY (id_benhnhan) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG HOÀN TIỀN
-- ============================================
CREATE TABLE IF NOT EXISTS hoan_tien (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_lichhen INT NOT NULL UNIQUE,
    id_thanhtoan INT NOT NULL,
    so_tien DECIMAL(12,0) NOT NULL,
    ly_do TEXT NOT NULL,
    trang_thai ENUM('cho_xu_ly','da_hoan_tien') NOT NULL DEFAULT 'cho_xu_ly',
    ma_giao_dich_hoan VARCHAR(100),
    xac_nhan_boi INT,
    xac_nhan_luc DATETIME,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_hoan_tien_created_at (created_at),
    KEY idx_hoan_tien_status (trang_thai),
    FOREIGN KEY (id_lichhen) REFERENCES lichhen(id) ON DELETE CASCADE,
    FOREIGN KEY (id_thanhtoan) REFERENCES thanhtoan(id) ON DELETE CASCADE,
    FOREIGN KEY (xac_nhan_boi) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BẢNG THÔNG BÁO BỆNH NHÂN
-- ============================================
CREATE TABLE IF NOT EXISTS thongbao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    action_url VARCHAR(500),
    action_label VARCHAR(100),
    dedupe_key VARCHAR(190) UNIQUE,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_thongbao_user_read_created (user_id,is_read,created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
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
