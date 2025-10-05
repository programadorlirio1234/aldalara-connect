<?php
/**
 * ============================================
 * AldaLara Connect - Configuração Global
 * ============================================
 */

// ============================================
// BASE DE DADOS
// ============================================
define('DB_HOST', '127.0.0.1');          // ou 'localhost'
define('DB_NAME', 'aldalara_connect');   // nome do banco
define('DB_USER', 'root');               // usuário do MySQL
define('DB_PASS', '');                   // senha do MySQL
define('DB_CHARSET', 'utf8mb4');

// ============================================
// CAMINHOS GLOBAIS
// ============================================

// Caminho absoluto no servidor (ex: C:\xampp\htdocs\aldalara-connect\)
define('BASE_DIR', __DIR__ . '/../');

// Caminho relativo (como aparece no navegador após localhost)
// ⚠️ Aqui podes ajustar conforme o nome da tua pasta dentro do htdocs.
// Exemplo: '/aldalara-connect/'  ou  '/testes/grid8/'
define('BASE_URL', '/aldalara-connect/');

// ============================================
// FUNÇÕES DE AJUDA
// ============================================

/**
 * Retorna o caminho completo de um arquivo dentro do projeto.
 */
function base_path(string $path = ''): string {
    return rtrim(BASE_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
}

/**
 * Retorna a URL completa (usada em links, CSS, JS, etc).
 */
function site_url(string $path = ''): string {
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

// ============================================
// SEGURANÇA E DEBUG
// ============================================
define('SESSION_NAME', 'aldalara_session');
define('CSRF_TOKEN_NAME', '_csrf_token');
define('PASSWORD_ALGO', PASSWORD_BCRYPT);
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}