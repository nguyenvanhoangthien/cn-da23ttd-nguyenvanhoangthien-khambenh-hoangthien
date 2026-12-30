-- Select the target database in phpMyAdmin before running this file.
-- Safe to run repeatedly; preserves existing payment records.
DROP PROCEDURE IF EXISTS medbook_migrate_vnpay_sandbox;
DELIMITER //
CREATE PROCEDURE medbook_migrate_vnpay_sandbox()
BEGIN
    DECLARE v_count INT DEFAULT 0;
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
      AND COLUMN_NAME = 'moi_truong';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan
            ADD COLUMN moi_truong ENUM('thuc','thu_nghiem') NOT NULL DEFAULT 'thuc'
            AFTER phuong_thuc;
    ELSE
        SELECT COLUMN_TYPE INTO v_column_type
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'thanhtoan'
          AND COLUMN_NAME = 'moi_truong';

        IF LOCATE('thuc', v_column_type) = 0
           OR LOCATE('thu_nghiem', v_column_type) = 0 THEN
            ALTER TABLE thanhtoan
                MODIFY moi_truong ENUM('that','sandbox','thuc','thu_nghiem')
                NOT NULL DEFAULT 'thuc';
        END IF;

        UPDATE thanhtoan SET moi_truong = 'thuc' WHERE moi_truong = 'that';
        UPDATE thanhtoan SET moi_truong = 'thu_nghiem' WHERE moi_truong = 'sandbox';

        SELECT COLUMN_TYPE INTO v_column_type
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'thanhtoan'
          AND COLUMN_NAME = 'moi_truong';
        IF v_column_type <> 'enum(''thuc'',''thu_nghiem'')' THEN
            ALTER TABLE thanhtoan
                MODIFY moi_truong ENUM('thuc','thu_nghiem') NOT NULL DEFAULT 'thuc';
        END IF;
    END IF;

    SELECT COUNT(*) INTO v_count
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanhtoan'
      AND COLUMN_NAME = 'het_han_luc';
    IF v_count = 0 THEN
        ALTER TABLE thanhtoan ADD COLUMN het_han_luc DATETIME NULL;
    END IF;

    SELECT COLUMN_TYPE INTO v_column_type
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanhtoan'
      AND COLUMN_NAME = 'trang_thai';
    IF LOCATE('het_han', v_column_type) = 0 THEN
        UPDATE thanhtoan SET trang_thai = 'cho_xu_ly' WHERE trang_thai IS NULL;
        ALTER TABLE thanhtoan
            MODIFY trang_thai ENUM(
                'cho_xu_ly','thanh_cong','that_bai','het_han','hoan_tien'
            ) DEFAULT 'cho_xu_ly';
    END IF;
END//
DELIMITER ;
CALL medbook_migrate_vnpay_sandbox();
DROP PROCEDURE medbook_migrate_vnpay_sandbox;
