<?php
/**
 * lib/files.php
 * 
 * Utilitários para manipulação de arquivos em AldaLara Connect 2.0
 * Funcionalidades:
 *   - Upload seguro de arquivos
 *   - Geração de nomes internos únicos
 *   - Remoção de arquivos
 *   - Validação de tipos e tamanhos
 */

class Files
{
    // Pasta base para armazenamento
    private static string $baseDir = __DIR__ . '/../storage/uploads';

    // Tipos MIME permitidos por padrão
    private static array $allowedMimes = [
        'image/jpeg', 'image/png', 'image/gif', 'application/pdf',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain', 'application/zip'
    ];

    // Tamanho máximo padrão (10MB)
    private static int $maxFileSize = 10485760;

    /**
     * Faz upload seguro de arquivo
     * @param array $file $_FILES['nome']
     * @param string|null $subdir Subpasta dentro de uploads
     * @param array|null $allowedMimes Tipos MIME permitidos
     * @param int|null $maxSize Tamanho máximo em bytes
     * @return array|false Retorna ['original'=>'...', 'internal'=>'...', 'size'=>...] ou false em erro
     */
    public static function upload(array $file, ?string $subdir = null, ?array $allowedMimes = null, ?int $maxSize = null)
    {
        $allowedMimes = $allowedMimes ?? self::$allowedMimes;
        $maxSize = $maxSize ?? self::$maxFileSize;

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        if ($file['size'] > $maxSize) {
            return false;
        }

        if (!in_array(mime_content_type($file['tmp_name']), $allowedMimes, true)) {
            return false;
        }

        $dir = rtrim(self::$baseDir, '/') . ($subdir ? "/$subdir" : '');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $originalName = basename($file['name']);
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $internalName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = "$dir/$internalName";

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return false;
        }

        return [
            'original' => $originalName,
            'internal' => $internalName,
            'size'     => $file['size'],
            'path'     => $destination
        ];
    }

    /**
     * Remove arquivo do storage
     * @param string $internalName
     * @param string|null $subdir
     * @return bool
     */
    public static function remove(string $internalName, ?string $subdir = null): bool
    {
        $file = rtrim(self::$baseDir, '/') . ($subdir ? "/$subdir/$internalName" : "/$internalName");
        if (is_file($file)) {
            return unlink($file);
        }
        return false;
    }

    /**
     * Gera nome interno único (para integração com DB)
     * @param string $originalName
     * @return string
     */
    public static function generateInternalName(string $originalName): string
    {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        return bin2hex(random_bytes(16)) . '.' . $ext;
    }

    /**
     * Valida arquivo antes de upload
     * @param array $file
     * @param array|null $allowedMimes
     * @param int|null $maxSize
     * @return bool
     */
    public static function validate(array $file, ?array $allowedMimes = null, ?int $maxSize = null): bool
    {
        $allowedMimes = $allowedMimes ?? self::$allowedMimes;
        $maxSize = $maxSize ?? self::$maxFileSize;

        if ($file['error'] !== UPLOAD_ERR_OK) return false;
        if ($file['size'] > $maxSize) return false;
        if (!in_array(mime_content_type($file['tmp_name']), $allowedMimes, true)) return false;

        return true;
    }

    /**
     * Retorna URL pública para arquivo
     * @param string $internalName
     * @param string|null $subdir
     * @return string
     */
    public static function url(string $internalName, ?string $subdir = null): string
    {
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        $path = $subdir ? "$subdir/$internalName" : $internalName;
        return "$baseUrl/storage/uploads/$path";
    }
}
