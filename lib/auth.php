<?php
/**
 * lib/auth.php
 * Módulo de autenticação e gestão de sessões.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

class Auth
{
    const VALID_ROLES = ['admin', 'teacher', 'student'];

    // Inicia sessão segura e gera CSRF token
    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_secure'   => !empty($_SERVER['HTTPS']), // Corrigido para HTTPS real
                'cookie_samesite' => 'Strict'
            ]);
            if (!isset($_SESSION['csrf'])) {
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
            }
        }
    }

    // Registra usuário
    public static function register(string $name, string $email, string $password, string $role = 'student'): bool
    {
        if (!in_array($role, self::VALID_ROLES)) return false;

        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (!$hash) return false;

        try {
            return (bool) DB::insert(
                "INSERT INTO users (name, email, password_hash, role, created_at, updated_at) 
                 VALUES (?, ?, ?, ?, NOW(), NOW())",
                [$name, strtolower(trim($email)), $hash, $role]
            );
        } catch (Exception $e) {
            return false;
        }
    }

    // Login
    public static function login(string $email, string $password): bool
    {
        try {
            $user = DB::fetch("SELECT * FROM users WHERE email = ?", [strtolower(trim($email))]);
            if (!$user) return false;

            // Se role está nula ou inválida → define como student por padrão
            if (empty($user['role']) || !in_array($user['role'], self::VALID_ROLES)) {
                $user['role'] = 'student';
            }

            if (password_verify($password, $user['password_hash'])) {
                self::initSession();
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['csrf']    = bin2hex(random_bytes(32));
                return true;
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    // Logout
    public static function logout(): void
    {
        self::initSession();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"], $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    // Verifica login
    public static function check(): bool
    {
        self::initSession();
        return !empty($_SESSION['user_id']);
    }

    // Retorna usuário logado
    public static function user(): ?array
    {
        if (!self::check()) return null;
        try {
            $user = DB::fetch("SELECT id, name, email, role FROM users WHERE id = ?", [$_SESSION['user_id']]);

            if ($user) {
                // Corrige role inválida ou nula com valor da sessão
                if (empty($user['role']) || !in_array($user['role'], self::VALID_ROLES)) {
                    $user['role'] = $_SESSION['role'] ?? 'student';
                }
                return $user;
            }
            return null;
        } catch (Exception $e) {
            self::logout();
            return null;
        }
    }

    // Verifica role
    public static function isRole(string $role): bool
    {
        self::initSession();
        return self::check() && ($_SESSION['role'] === $role) && in_array($role, self::VALID_ROLES);
    }

    // CSRF token
    public static function csrfToken(): ?string
    {
        self::initSession();
        return $_SESSION['csrf'] ?? null;
    }

    // Verifica CSRF token
    public static function verifyCsrf(string $token): bool
    {
        self::initSession();
        return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }
}
