ALTER TABLE chuyenkhoa
    ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL DEFAULT NULL;

UPDATE chuyenkhoa
SET updated_at = created_at
WHERE updated_at IS NULL;
