<?php
/**
 * lib/db.php
 * PDO wrapper e helpers para AldaLara Connect 2.0
 * Versão robusta, com singleton PDO, métodos utilitários e suporte a transações.
 * Requer config/config.php (constantes DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_CHARSET)
 *
 * Uso rápido:
 *   $pdo = get_db_connection();
 *   $row = db_fetch('SELECT * FROM users WHERE id = :id', [':id' => 1]);
 */

require_once __DIR__ . '/../config/config.php';

class DB
{
    /** @var ?PDO */
    private static $pdo = null;

    // evitar instanciação
    private function __construct() {}

    /**
     * Retorna a instância PDO (cria se não existir)
     * @return PDO
     * @throws PDOException
     */
    public static function getPDO(): PDO
    {
        if (self::$pdo === null) {
            self::connect();
        }
        return self::$pdo;
    }

    /**
     * Estabelece a ligação PDO com opções seguras
     */
    private static function connect(): void
    {
        $host = defined('DB_HOST') ? DB_HOST : (getenv('DB_HOST') ?: '127.0.0.1');
        $name = defined('DB_NAME') ? DB_NAME : (getenv('DB_NAME') ?: 'aldalara_connect');
        $user = defined('DB_USER') ? DB_USER : (getenv('DB_USER') ?: 'root');
        $pass = defined('DB_PASS') ? DB_PASS : (getenv('DB_PASS') ?: '');
        $charset = defined('DB_CHARSET') ? DB_CHARSET : (getenv('DB_CHARSET') ?: 'utf8mb4');
        $port = getenv('DB_PORT') ?: 3306;

        $dsn = "mysql:host={$host};dbname={$name};port={$port};charset={$charset}";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => (getenv('DB_PERSISTENT') === '1')
        ];

        try {
            self::$pdo = new PDO($dsn, $user, $pass, $options);
            // garantir charset/collation
            try {
                self::$pdo->exec("SET NAMES '{$charset}' COLLATE 'utf8mb4_general_ci'");
            } catch (PDOException $e) {
                if (defined('DEBUG_MODE') && DEBUG_MODE) {
                    error_log("Warning setting names: " . $e->getMessage());
                }
            }
        } catch (PDOException $e) {
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                throw $e;
            }
            error_log('DB connection error: ' . $e->getMessage());
            http_response_code(500);
            die('Database connection error.');
        }
    }

    /**
     * Executa um prepared statement e retorna o PDOStatement
     * @param string $sql
     * @param array $params
     * @return PDOStatement
     */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $pdo = self::getPDO();

        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            error_log("[DB] $sql | params=" . json_encode($params));
        }

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                throw $e;
            }
            error_log('DB query error: ' . $e->getMessage() . ' | SQL: ' . $sql);
            throw $e;
        }
    }

    /** Fetch single row (array ou false) */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::run($sql, $params);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** Fetch single row (alias antigo para compatibilidade) */
    public static function fetch(string $sql, array $params = [])
    {
        return self::fetchOne($sql, $params);
    }

    /** Fetch all rows */
    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::run($sql, $params);
        return $stmt->fetchAll();
    }

    /** Fetch single column value */
    public static function fetchColumn(string $sql, array $params = [], int $col = 0)
    {
        $stmt = self::run($sql, $params);
        return $stmt->fetchColumn($col);
    }

    /** Insert helper - retorna lastInsertId */
    public static function insert(string $sql, array $params = []): string
    {
        $stmt = self::run($sql, $params);
        return self::getPDO()->lastInsertId();
    }

    /** Execute for update/delete - retorna rowCount */
    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::run($sql, $params);
        return $stmt->rowCount();
    }

    /** Transaction helper with closure */
    public static function transaction(callable $callback)
    {
        $pdo = self::getPDO();
        try {
            $pdo->beginTransaction();
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function beginTransaction(): bool
    {
        return self::getPDO()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::getPDO()->commit();
    }

    public static function rollBack(): bool
    {
        return self::getPDO()->rollBack();
    }

    public static function lastInsertId(): string
    {
        return self::getPDO()->lastInsertId();
    }

    public static function quote($value)
    {
        return self::getPDO()->quote($value);
    }
}

// ==== Helper functions (retrocompatibilidade) ====
function get_db_connection(): PDO
{
    return DB::getPDO();
}

function db_run(string $sql, array $params = [])
{
    return DB::run($sql, $params);
}

function db_fetch(string $sql, array $params = [])
{
    return DB::fetchOne($sql, $params);
}

function db_fetch_all(string $sql, array $params = []): array
{
    return DB::fetchAll($sql, $params);
}

function db_fetch_column(string $sql, array $params = [], int $col = 0)
{
    return DB::fetchColumn($sql, $params, $col);
}

function db_insert(string $sql, array $params = [])
{
    return DB::insert($sql, $params);
}

function db_execute(string $sql, array $params = [])
{
    return DB::execute($sql, $params);
}
?>
