-- Select the target database in phpMyAdmin before running this file.
-- Back up the database first. This migration is re-runnable and does not
-- delete or overwrite payment data. It aborts before changing the schema if
-- existing transaction references are duplicated.

DROP PROCEDURE IF EXISTS medbook_migrate_payment_safe;
DELIMITER //
CREATE PROCEDURE medbook_migrate_payment_safe()
BEGIN
    DECLARE v_count INT DEFAULT 0;
    DECLARE v_duplicate_count BIGINT DEFAULT 0;
    DECLARE v_column_type TEXT;

    IF DATABASE() IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Select the target database before running this migration.';
    END IF;

    SELECT COUNT(*) INTO v_count
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanhtoan'
      AND TABLE_TYPE = 'BASE TABLE';
    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The thanhtoan table was not found in the selected database.';
    END IF;

    SELECT COUNT(*) INTO v_count
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanhtoan'
      AND COLUMN_NAME IN ('phuong_thuc', 'ma_giao_dich');
    IF v_count <> 2 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The thanhtoan table is missing required base payment columns.';
    END IF;

    SELECT COUNT(*) INTO v_duplicate_count
    FROM (
        SELECT ma_giao_dich
        FROM thanhtoan
        WHERE ma_giao_dich IS NOT NULL
        GROUP BY ma_giao_dich
        HAVING COUNT(*) > 1
    ) AS duplicate_references;
    IF v_duplicate_count > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Duplicate ma_giao_dich values exist; resolve them before adding unique indexes.';
    END IF;

    SELECT COUNT(*) INTO v_count
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanhtoan'
      AND COLUMN_NAME = 'ma_tham_chieu_cong_thanh_toan';
    IF v_count = 1 THEN
        SELECT COUNT(*) INTO v_duplicate_count
        FROM (
            SELECT ma_tham_chieu_cong_thanh_toan
            FROM thanhtoan
            WHERE ma_tham_chieu_cong_thanh_toan IS NOT NULL
            GROUP BY ma_tham_chieu_cong_thanh_toan
            HAVING COUNT(*) > 1
        ) AS duplicate_gateway_references;
        IF v_duplicate_count > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Duplicate gateway references exist; resolve them before migration.';
        END IF;
    END IF;

    SELECT COLUMN_TYPE INTO v_column_type
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanhtoan'
      AND COLUMN_NAME = 'phuong_thuc';
    IF LOCATE('qr_ngan_hang', v_column_type) = 0
       OR LOCATE('vnpay_sandbox', v_column_type) = 0 THEN
        ALTER TABLE thanhtoan
            MODIFY phuong_thuc ENUM(
                'tien_mat',
                'chuyen_khoan',
                'gia_lap',
                'momo',
                'vnpay',
                'zalopay',
                'viettelpay',
                'qr_ngan_hang',
                'vnpay_sandbox'
            ) DEFAULT 'tien_mat';
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'moi_truong';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN moi_truong ENUM('thuc','thu_nghiem') NOT NULL DEFAULT 'thuc' AFTER phuong_thuc;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'ma_giao_dich_ngan_hang';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN ma_giao_dich_ngan_hang VARCHAR(100) NULL AFTER ma_giao_dich;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'ma_tham_chieu_cong_thanh_toan';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN ma_tham_chieu_cong_thanh_toan VARCHAR(100) NULL AFTER ma_giao_dich_ngan_hang;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'vnp_create_date';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN vnp_create_date CHAR(14) NULL AFTER ma_tham_chieu_cong_thanh_toan;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'vnp_querydr_last_at';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN vnp_querydr_last_at DATETIME NULL AFTER vnp_create_date;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'xac_nhan_boi';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN xac_nhan_boi INT NULL AFTER vnp_querydr_last_at;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'xac_nhan_luc';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN xac_nhan_luc DATETIME NULL AFTER xac_nhan_boi;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'ly_do_tu_choi';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN ly_do_tu_choi TEXT NULL AFTER xac_nhan_luc;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'het_han_luc';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN het_han_luc DATETIME NULL AFTER ly_do_tu_choi;
    END IF;

    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanhtoan' AND COLUMN_NAME = 'updated_at';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN updated_at DATETIME NULL DEFAULT NULL
            ON UPDATE CURRENT_TIMESTAMP AFTER created_at;
    END IF;

    SELECT COUNT(*) INTO v_count
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanhtoan'
      AND INDEX_NAME = 'uq_thanhtoan_ma_giao_dich';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD UNIQUE KEY uq_thanhtoan_ma_giao_dich (ma_giao_dich);
    END IF;

    SELECT COUNT(*) INTO v_count
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanhtoan'
      AND INDEX_NAME = 'uq_thanhtoan_ma_tham_chieu';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD UNIQUE KEY uq_thanhtoan_ma_tham_chieu (ma_tham_chieu_cong_thanh_toan);
    END IF;
END//
DELIMITER ;

CALL medbook_migrate_payment_safe();
DROP PROCEDURE IF EXISTS medbook_migrate_payment_safe;

-- Read-only post-migration checks.
SHOW COLUMNS FROM thanhtoan;
SHOW INDEX FROM thanhtoan;
SELECT
    (SELECT COUNT(*) FROM thanhtoan t LEFT JOIN lichhen l ON l.id = t.id_lichhen WHERE l.id IS NULL)
        AS orphan_appointments,
    (SELECT COUNT(*) FROM thanhtoan t LEFT JOIN users u ON u.id = t.id_benhnhan WHERE u.id IS NULL)
        AS orphan_patients;
