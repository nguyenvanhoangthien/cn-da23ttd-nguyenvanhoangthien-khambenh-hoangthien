<?php
/**
 * Base Model
 * Cung cấp kết nối database và các helper query dùng chung.
 */
abstract class Model
{
    protected mysqli $db;

    public function __construct()
    {
        // Tái sử dụng kết nối singleton
        $this->db = Database::getConnection();
    }

    protected function pdo(): PDO
    {
        return Database::getPdoConnection();
    }

    /** Escape string an toàn */
    protected function esc(string $value): string
    {
        return mysqli_real_escape_string($this->db, $value);
    }

    /** Thực thi query, trả về mysqli_result hoặc throw Exception */
    protected function query(string $sql): mysqli_result|bool
    {
        $result = mysqli_query($this->db, $sql);
        if ($result === false) {
            error_log("SQL Error: " . mysqli_error($this->db) . " | Query: $sql");
            throw new RuntimeException("Lỗi truy vấn cơ sở dữ liệu.");
        }
        return $result;
    }

    /** Lấy một dòng duy nhất */
    protected function fetchOne(string $sql): ?array
    {
        $result = $this->query($sql);
        $row = mysqli_fetch_assoc($result);
        return $row ?: null;
    }

    /** Lấy nhiều dòng */
    protected function fetchAll(string $sql): array
    {
        $result = $this->query($sql);
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }

    /** Thực thi INSERT/UPDATE/DELETE */
    protected function execute(string $sql): bool
    {
        return (bool)$this->query($sql);
    }

    /** ID vừa INSERT */
    protected function lastInsertId(): int
    {
        return (int)mysqli_insert_id($this->db);
    }

    /** Số dòng bị ảnh hưởng */
    protected function affectedRows(): int
    {
        return (int)mysqli_affected_rows($this->db);
    }
}
