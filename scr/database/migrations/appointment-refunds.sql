-- Migration idempotent for appointment payment confirmation and refunds.
DELIMITER //
DROP PROCEDURE IF EXISTS medbook_add_column_if_missing//
CREATE PROCEDURE medbook_add_column_if_missing(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_column
    ) THEN
        SET @medbook_ddl = CONCAT(
            'ALTER TABLE `', REPLACE(p_table, '`', '``'), '` ADD COLUMN `',
            REPLACE(p_column, '`', '``'), '` ', p_definition
        );
        PREPARE medbook_stmt FROM @medbook_ddl;
        EXECUTE medbook_stmt;
        DEALLOCATE PREPARE medbook_stmt;
    END IF;
END//
DELIMITER ;

CALL medbook_add_column_if_missing('lichhen', 'nguoi_huy', "ENUM('benhnhan','bacsi','admin','system') NULL");
CALL medbook_add_column_if_missing('lichhen', 'huy_luc', 'DATETIME NULL');
DROP PROCEDURE IF EXISTS medbook_add_column_if_missing;

ALTER TABLE lichhen
    MODIFY COLUMN trangthai ENUM(
        'cho_thanh_toan','cho_xac_nhan','da_xac_nhan','da_huy','hoan_thanh'
    ) NOT NULL DEFAULT 'cho_thanh_toan',
    MODIFY COLUMN thanh_toan ENUM(
        'chua_thanh_toan','da_thanh_toan','cho_hoan_tien','hoan_tien'
    ) NOT NULL DEFAULT 'chua_thanh_toan';

ALTER TABLE thanhtoan
    MODIFY COLUMN trang_thai ENUM(
        'cho_xu_ly','thanh_cong','that_bai','het_han','cho_hoan_tien','hoan_tien'
    ) NOT NULL DEFAULT 'cho_xu_ly';

CREATE TABLE IF NOT EXISTS hoan_tien (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_lichhen INT NOT NULL,
    id_thanhtoan INT NOT NULL,
    so_tien DECIMAL(12,0) NOT NULL,
    ly_do TEXT NOT NULL,
    trang_thai ENUM('cho_xu_ly','da_hoan_tien') NOT NULL DEFAULT 'cho_xu_ly',
    ma_giao_dich_hoan VARCHAR(100) NULL,
    xac_nhan_boi INT NULL,
    xac_nhan_luc DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_hoan_tien_lichhen (id_lichhen),
    KEY idx_hoan_tien_created_at (created_at),
    KEY idx_hoan_tien_status (trang_thai),
    CONSTRAINT fk_hoan_tien_lichhen FOREIGN KEY (id_lichhen)
        REFERENCES lichhen(id) ON DELETE CASCADE,
    CONSTRAINT fk_hoan_tien_thanhtoan FOREIGN KEY (id_thanhtoan)
        REFERENCES thanhtoan(id) ON DELETE CASCADE,
    CONSTRAINT fk_hoan_tien_admin FOREIGN KEY (xac_nhan_boi)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS thongbao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    action_url VARCHAR(500) NULL,
    action_label VARCHAR(100) NULL,
    dedupe_key VARCHAR(190) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_thongbao_dedupe_key (dedupe_key),
    KEY idx_thongbao_user_read_created (user_id, is_read, created_at),
    CONSTRAINT fk_thongbao_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

UPDATE lichhen l
LEFT JOIN (
    SELECT id_lichhen, MAX(trang_thai = 'thanh_cong') AS da_thanh_toan
    FROM thanhtoan
    GROUP BY id_lichhen
) t ON t.id_lichhen = l.id
SET l.trangthai = CASE
        WHEN COALESCE(t.da_thanh_toan, 0) = 1 THEN 'da_xac_nhan'
        WHEN l.thanh_toan = 'chua_thanh_toan' THEN 'cho_thanh_toan'
        ELSE l.trangthai
    END,
    l.thanh_toan = CASE
        WHEN COALESCE(t.da_thanh_toan, 0) = 1 THEN 'da_thanh_toan'
        ELSE l.thanh_toan
    END
WHERE l.trangthai IN ('cho_xac_nhan','da_xac_nhan');
