<?php
/**
 * lib/validation.php
 * 
 * Funções utilitárias de validação de dados.
 */

class Validation
{
    /** Valida email */
    public static function email(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    /** Valida nome (mínimo 2 caracteres, apenas letras e espaços) */
    public static function name(string $name): bool
    {
        return preg_match("/^[\p{L} ]{2,100}$/u", trim($name)) === 1;
    }

    /** Valida senha (mínimo 6 caracteres, ao menos 1 letra e 1 número) */
    public static function password(string $password): bool
    {
        return preg_match("/^(?=.*[A-Za-z])(?=.*\d).{6,}$/", $password) === 1;
    }

    /** Valida role (apenas valores permitidos) */
    public static function role(string $role): bool
    {
        $allowed = ['admin', 'teacher', 'student'];
        return in_array($role, $allowed, true);
    }

    /** Verifica se string tem comprimento dentro de limites */
    public static function length(string $value, int $min, int $max): bool
    {
        $len = mb_strlen($value, 'UTF-8');
        return $len >= $min && $len <= $max;
    }

    /** Sanitize string (remoção de tags e espaços extras) */
    public static function sanitize(string $value): string
    {
        return trim(strip_tags($value));
    }
}
