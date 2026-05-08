<?php
class Auth {
    public static function check(): bool {
        return isset($_SESSION['user_id']);
    }

    public static function user(): ?array {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int {
        return $_SESSION['user_id'] ?? null;
    }

    public static function role(): string {
        return $_SESSION['user']['role'] ?? '';
    }

    public static function isAdmin(): bool {
        return self::role() === 'Admin';
    }

    public static function login(string $username, string $password): bool {
        $user = Database::fetchOne(
            "SELECT * FROM users WHERE username = ? AND is_active = 1",
            [$username]
        );
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user']    = $user;
            return true;
        }
        return false;
    }

    public static function logout(): void {
        session_destroy();
        header('Location: /');
        exit;
    }

    public static function require(): void {
        if (!self::check()) {
            header('Location: /auth/login');
            exit;
        }
    }

    public static function requireAdmin(): void {
        self::require();
        if (!self::isAdmin()) {
            http_response_code(403);
            exit('غير مصرح');
        }
    }
}
