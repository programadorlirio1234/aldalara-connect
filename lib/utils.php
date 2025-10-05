<?php
/**
 * lib/utils.php
 * 
 * Funções utilitárias gerais (sanitização, CSRF, helpers).
 */

class Utils
{
    /**
     * Sanitiza string para evitar XSS (escape HTML)
     */
    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Gera um token aleatório (ex: para CSRF ou reset de senha)
     */
    public static function randomToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * Retorna valor do POST/GET sanitizado
     */
    public static function input(string $key, $default = null): ?string
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        if ($value === null) {
            return null;
        }
        return trim(filter_var($value, FILTER_SANITIZE_STRING));
    }

    /**
     * Cria e retorna token CSRF
     */
    public static function csrfToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /**
     * Valida token CSRF
     */
    public static function verifyCsrf(string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    /**
     * Gera input hidden de CSRF (para forms HTML)
     */
    public static function csrfField(): string
    {
        $token = self::csrfToken();
        return '<input type="hidden" name="csrf" value="' . self::e($token) . '">';
    }

    /**
     * Redireciona para outra página
     */
    public static function redirect(string $url): void
    {
        header("Location: $url");
        exit;
    }
}
