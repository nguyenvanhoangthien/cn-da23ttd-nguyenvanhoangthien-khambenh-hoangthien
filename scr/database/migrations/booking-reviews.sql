CREATE TABLE IF NOT EXISTS danhgia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_lichhen INT NOT NULL,
    id_benhnhan INT NOT NULL,
    id_bacsi INT NOT NULL,
    so_sao INT NOT NULL,
    nhan_xet TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_danhgia_id_lichhen (id_lichhen),
    FOREIGN KEY (id_lichhen) REFERENCES lichhen(id) ON DELETE CASCADE,
    FOREIGN KEY (id_benhnhan) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_bacsi) REFERENCES bacsi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @review_unique_exists = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'danhgia'
      AND index_name = 'uq_danhgia_id_lichhen'
);
SET @review_migration_sql = IF(
    @review_unique_exists = 0,
    'ALTER TABLE danhgia ADD UNIQUE KEY uq_danhgia_id_lichhen (id_lichhen)',
    'SELECT 1'
);
PREPARE review_migration_statement FROM @review_migration_sql;
EXECUTE review_migration_statement;
DEALLOCATE PREPARE review_migration_statement;
