<?php
require_once __DIR__ . '/../../includes/env.php';

/**
 * Database – Singleton kết nối MySQL, bảo đảm chỉ tạo một kết nối cho mỗi request.
 */
class Database
{
    private static ?mysqli $connection = null;
    private static ?PDO $pdoConnection = null;

    public static function getConnection(): mysqli
    {
        if (self::$connection === null) {
            $settings = self::connectionSettings();

            try {
                $connection = mysqli_connect(
                    $settings['host'],
                    $settings['user'],
                    $settings['password'],
                    $settings['name'],
                    $settings['port']
                );
            } catch (mysqli_sql_exception $exception) {
                error_log('MedBook database connection failed: ' . $exception->getMessage());
                throw new RuntimeException('Không thể kết nối cơ sở dữ liệu.', 0, $exception);
            }

            if (!$connection) {
                error_log('MedBook database connection failed: ' . mysqli_connect_error());
                throw new RuntimeException('Không thể kết nối cơ sở dữ liệu.');
            }

            if (!mysqli_set_charset($connection, 'utf8mb4')) {
                mysqli_close($connection);
                throw new RuntimeException('Không thể thiết lập bộ ký tự cơ sở dữ liệu.');
            }

            $timezoneOffset = (new DateTimeImmutable('now', medbookAppTimezone()))->format('P');
            if (!mysqli_query($connection, "SET time_zone = '$timezoneOffset'")) {
                error_log('MedBook database timezone setup failed: ' . mysqli_error($connection));
                mysqli_close($connection);
                throw new RuntimeException('Không thể thiết lập múi giờ cơ sở dữ liệu.');
            }

            self::$connection = $connection;
        }

        return self::$connection;
    }

    public static function getPdoConnection(): PDO
    {
        if (self::$pdoConnection === null) {
            $settings = self::connectionSettings();
            $dsn = 'mysql:host=' . $settings['host']
                . ';port=' . $settings['port']
                . ';dbname=' . $settings['name']
                . ';charset=utf8mb4';

            try {
                $connection = new PDO($dsn, $settings['user'], $settings['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                $timezoneOffset = (new DateTimeImmutable('now', medbookAppTimezone()))->format('P');
                $timezoneStatement = $connection->prepare('SET time_zone = ?');
                $timezoneStatement->execute([$timezoneOffset]);
            } catch (PDOException $exception) {
                error_log('MedBook PDO database connection failed: ' . $exception->getMessage());
                throw new RuntimeException('Không thể kết nối cơ sở dữ liệu.', 0, $exception);
            }

            self::$pdoConnection = $connection;
        }

        return self::$pdoConnection;
    }

    private static function connectionSettings(): array
    {
        $environment = medbookAppEnvironment();
        $suffix = strtoupper($environment);
        $host = medbookEnv('DB_HOST_' . $suffix, $environment === 'local' ? 'localhost' : '');
        $name = medbookEnv('DB_NAME_' . $suffix, $environment === 'local' ? 'kham_benh' : '');
        $user = medbookEnv('DB_USER_' . $suffix, $environment === 'local' ? 'root' : '');
        $password = medbookEnv('DB_PASSWORD_' . $suffix);
        $portValue = medbookEnv('DB_PORT_' . $suffix, '3306');

        if ($host === '' || $name === '' || $user === '' || !ctype_digit($portValue)) {
            throw new RuntimeException('Cấu hình kết nối cơ sở dữ liệu chưa đầy đủ.');
        }

        return [
            'host' => $host,
            'name' => $name,
            'user' => $user,
            'password' => $password,
            'port' => (int)$portValue,
        ];
    }

    // Không cho phép khởi tạo trực tiếp
    private function __construct() {}
    private function __clone() {}
}
