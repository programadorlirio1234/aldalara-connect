<?php
/**
 * lib/logger.php
 * 
 * Sistema simples de logging para AldaLara Connect 2.0
 * Permite registrar erros, warnings e eventos importantes.
 * Pode ser usado para depuração em DEV ou auditoria em PROD.
 */

class Logger
{
    private static string $logDir = __DIR__ . '/../logs';
    private static string $defaultFile = 'app.log';

    /**
     * Registra uma mensagem no log
     * @param string $message
     * @param string $level  ('INFO', 'WARNING', 'ERROR')
     * @param string|null $file  nome do arquivo de log opcional
     */
    public static function log(string $message, string $level = 'INFO', ?string $file = null): void
    {
        if (!is_dir(self::$logDir)) {
            mkdir(self::$logDir, 0755, true);
        }

        $filePath = self::$logDir . '/' . ($file ?? self::$defaultFile);
        $date = date('Y-m-d H:i:s');
        $line = "[$date] [$level] $message" . PHP_EOL;

        file_put_contents($filePath, $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Registra um erro
     */
    public static function error(string $message, ?string $file = null): void
    {
        self::log($message, 'ERROR', $file);
    }

    /**
     * Registra um aviso
     */
    public static function warning(string $message, ?string $file = null): void
    {
        self::log($message, 'WARNING', $file);
    }

    /**
     * Registra informação geral
     */
    public static function info(string $message, ?string $file = null): void
    {
        self::log($message, 'INFO', $file);
    }
}
