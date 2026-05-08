<?php
class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = self::buildDsn();
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            self::$instance = new PDO($dsn['dsn'], $dsn['user'], $dsn['pass'], $options);
            if ($dsn['driver'] === 'mysql') {
                self::$instance->exec("SET NAMES utf8mb4");
            }
        }
        return self::$instance;
    }

    private static function buildDsn(): array {
        $url = getenv('DATABASE_URL');
        if ($url) {
            // Parse PostgreSQL URL: postgresql://user:pass@host:port/dbname
            $parsed = parse_url($url);
            $driver = ($parsed['scheme'] === 'postgresql' || $parsed['scheme'] === 'postgres') ? 'pgsql' : 'mysql';
            $host   = $parsed['host'];
            $port   = $parsed['port'] ?? ($driver === 'pgsql' ? 5432 : 3306);
            $dbname = ltrim($parsed['path'], '/');
            $user   = $parsed['user'];
            $pass   = $parsed['pass'];
            return [
                'dsn'    => "{$driver}:host={$host};port={$port};dbname={$dbname}",
                'user'   => $user,
                'pass'   => $pass,
                'driver' => $driver,
            ];
        }

        // Local MySQL fallback
        $host   = getenv('DB_HOST')   ?: '127.0.0.1';
        $port   = getenv('DB_PORT')   ?: '3306';
        $dbname = getenv('DB_NAME')   ?: 'water_erp';
        $user   = getenv('DB_USER')   ?: 'root';
        $pass   = getenv('DB_PASS')   ?: '';
        return [
            'dsn'    => "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
            'user'   => $user,
            'pass'   => $pass,
            'driver' => 'mysql',
        ];
    }

    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetchAll(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array {
        $row = self::query($sql, $params)->fetch();
        return $row ?: null;
    }

    public static function fetchValue(string $sql, array $params = []) {
        return self::query($sql, $params)->fetchColumn();
    }

    public static function lastInsertId(): string {
        return self::getInstance()->lastInsertId();
    }

    public static function beginTransaction(): void { self::getInstance()->beginTransaction(); }
    public static function commit(): void           { self::getInstance()->commit(); }
    public static function rollback(): void         { self::getInstance()->rollBack(); }

    public static function setting(string $key, $default = null): ?string {
        $val = self::fetchValue("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
        return $val !== false ? $val : $default;
    }
}
