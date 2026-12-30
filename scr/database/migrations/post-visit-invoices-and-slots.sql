-- Post-visit invoices, independent appointment/payment states, and unique active slots.
-- Run once against the selected application database. Existing duplicate active slots
-- must be reviewed and resolved before this migration can continue.

DELIMITER //
DROP PROCEDURE IF EXISTS medbook_assert_no_active_slot_duplicates//
CREATE PROCEDURE medbook_assert_no_active_slot_duplicates()
BEGIN
    IF EXISTS (
        SELECT 1
        FROM lichhen
        WHERE trangthai <> 'da_huy'
        GROUP BY id_bacsi, ngay_kham, gio_kham
        HAVING COUNT(*) > 1
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Active appointment slot duplicates exist; resolve them before migration.';
    END IF;
END//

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

DROP PROCEDURE IF EXISTS medbook_add_index_if_missing//
CREATE PROCEDURE medbook_add_index_if_missing(
    IN p_table VARCHAR(64),
    IN p_index VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND INDEX_NAME = p_index
    ) THEN
        SET @medbook_ddl = CONCAT(
            'ALTER TABLE `', REPLACE(p_table, '`', '``'), '` ADD ',
            p_definition
        );
        PREPARE medbook_stmt FROM @medbook_ddl;
        EXECUTE medbook_stmt;
        DEALLOCATE PREPARE medbook_stmt;
    END IF;
END//

DROP PROCEDURE IF EXISTS medbook_add_foreign_key_if_missing//
CREATE PROCEDURE medbook_add_foreign_key_if_missing(
    IN p_table VARCHAR(64),
    IN p_constraint VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND CONSTRAINT_NAME = p_constraint
          AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ) THEN
        SET @medbook_ddl = CONCAT(
            'ALTER TABLE `', REPLACE(p_table, '`', '``'), '` ADD CONSTRAINT `',
            REPLACE(p_constraint, '`', '``'), '` ', p_definition
        );
        PREPARE medbook_stmt FROM @medbook_ddl;
        EXECUTE medbook_stmt;
        DEALLOCATE PREPARE medbook_stmt;
    END IF;
END//
DELIMITER ;

CALL medbook_assert_no_active_slot_duplicates();
DROP PROCEDURE IF EXISTS medbook_assert_no_active_slot_duplicates;

CREATE TABLE IF NOT EXISTS hoadon (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ma_hoadon VARCHAR(32) NOT NULL UNIQUE,
    id_lichhen INT NOT NULL,
    id_benhnhan INT NOT NULL,
    phi_kham DECIMAL(12,0) NOT NULL,
    tien_thuoc DECIMAL(12,0) NOT NULL DEFAULT 0,
    tong_tien DECIMAL(12,0) NOT NULL,
    trang_thai ENUM('chua_thanh_toan','da_thanh_toan') NOT NULL DEFAULT 'chua_thanh_toan',
    phuong_thuc_thanh_toan VARCHAR(40) DEFAULT NULL,
    xac_nhan_boi INT DEFAULT NULL,
    xac_nhan_luc DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_hoadon_lichhen (id_lichhen),
    KEY idx_hoadon_status_created (trang_thai, created_at),
    CONSTRAINT fk_hoadon_lichhen FOREIGN KEY (id_lichhen)
        REFERENCES lichhen(id) ON DELETE CASCADE,
    CONSTRAINT fk_hoadon_benhnhan FOREIGN KEY (id_benhnhan)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_hoadon_xacnhan FOREIGN KEY (xac_nhan_boi)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CALL medbook_add_column_if_missing(
    'hoso_benhan',
    'tien_thuoc',
    'DECIMAL(12,0) NOT NULL DEFAULT 0 AFTER don_thuoc'
);
CALL medbook_add_column_if_missing(
    'thanhtoan',
    'id_hoadon',
    'INT NULL DEFAULT NULL AFTER id_lichhen'
);

ALTER TABLE lichhen
    MODIFY COLUMN trangthai ENUM(
        'cho_thanh_toan','cho_xac_nhan','da_dat','da_xac_nhan',
        'dang_kham','hoan_thanh','da_huy','vang_mat'
    ) NOT NULL DEFAULT 'da_dat';

UPDATE lichhen
SET trangthai = 'da_dat'
WHERE trangthai IN ('cho_thanh_toan', 'cho_xac_nhan');

ALTER TABLE lichhen
    MODIFY COLUMN trangthai ENUM(
        'da_dat','da_xac_nhan','dang_kham','hoan_thanh','da_huy','vang_mat'
    ) NOT NULL DEFAULT 'da_dat';

CALL medbook_add_column_if_missing(
    'lichhen',
    'gio_kham_dang_dat',
    'TIME GENERATED ALWAYS AS (CASE WHEN trangthai = ''da_huy'' THEN NULL ELSE gio_kham END) STORED'
);
CALL medbook_add_index_if_missing(
    'lichhen',
    'uq_lichhen_active_slot',
    'UNIQUE KEY `uq_lichhen_active_slot` (`id_bacsi`,`ngay_kham`,`gio_kham_dang_dat`)'
);
CALL medbook_add_foreign_key_if_missing(
    'thanhtoan',
    'fk_thanhtoan_hoadon',
    'FOREIGN KEY (`id_hoadon`) REFERENCES `hoadon` (`id`) ON DELETE SET NULL'
);

-- Preserve completed visits and legacy prepayments as invoices. Old prescriptions
-- do not record medicine prices, so their migrated medicine charge is zero.
INSERT IGNORE INTO hoadon (
    ma_hoadon, id_lichhen, id_benhnhan, phi_kham, tien_thuoc, tong_tien,
    trang_thai, phuong_thuc_thanh_toan, xac_nhan_boi, xac_nhan_luc
)
SELECT
    CONCAT('HD', LPAD(l.id, 10, '0')),
    l.id,
    l.id_benhnhan,
    l.phi_kham,
    COALESCE(h.tien_thuoc, 0),
    COALESCE(p.so_tien, l.phi_kham) + COALESCE(h.tien_thuoc, 0),
    CASE
        WHEN l.thanh_toan = 'da_thanh_toan' OR p.id IS NOT NULL THEN 'da_thanh_toan'
        ELSE 'chua_thanh_toan'
    END,
    p.phuong_thuc,
    p.xac_nhan_boi,
    p.xac_nhan_luc
FROM lichhen l
LEFT JOIN hoso_benhan h ON h.id_lichhen = l.id
LEFT JOIN (
    SELECT t.id, t.id_lichhen, t.so_tien, t.phuong_thuc, t.xac_nhan_boi, t.xac_nhan_luc
    FROM thanhtoan t
    INNER JOIN (
        SELECT id_lichhen, MAX(id) AS id
        FROM thanhtoan
        WHERE trang_thai = 'thanh_cong'
        GROUP BY id_lichhen
    ) latest ON latest.id = t.id
) p ON p.id_lichhen = l.id
WHERE l.trangthai = 'hoan_thanh'
   OR (l.trangthai <> 'da_huy'
       AND (l.thanh_toan = 'da_thanh_toan' OR p.id IS NOT NULL));

UPDATE thanhtoan t
INNER JOIN hoadon h ON h.id_lichhen = t.id_lichhen
SET t.id_hoadon = h.id
WHERE t.id_hoadon IS NULL;

DROP PROCEDURE IF EXISTS medbook_add_column_if_missing;
DROP PROCEDURE IF EXISTS medbook_add_index_if_missing;
DROP PROCEDURE IF EXISTS medbook_add_foreign_key_if_missing;
