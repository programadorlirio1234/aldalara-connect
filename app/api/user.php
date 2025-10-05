<?php
/**
 * api/users.php
 * 
 * Endpoints relacionados a usuários.
 * Ações: list, view, update, password, delete
 */

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/db.php';
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/utils.php';


header('Content-Type: application/json; charset=utf-8');

// Helper de resposta JSON
function json_response($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

switch ($action) {

    /**
     * Lista todos os usuários (apenas admin)
     */
    case 'list':
        if (!Auth::isRole('admin')) {
            json_response(['error' => 'Unauthorized'], 403);
        }
        $users = DB::fetchAll("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC");
        json_response(['success' => true, 'users' => $users]);
        break;

    /**
     * Ver dados de um usuário específico
     */
    case 'view':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_response(['error' => 'Invalid user id'], 400);
        }

        // Admin pode ver qualquer um, user só o próprio
        if (!Auth::check()) {
            json_response(['error' => 'Unauthorized'], 403);
        }
        if (!Auth::isRole('admin') && Auth::user()['id'] !== $id) {
            json_response(['error' => 'Forbidden'], 403);
        }

        $user = DB::fetch("SELECT id, name, email, role, created_at FROM users WHERE id = ?", [$id]);
        if (!$user) {
            json_response(['error' => 'User not found'], 404);
        }
        json_response(['success' => true, 'user' => $user]);
        break;

    /**
     * Atualizar perfil do usuário logado
     */
    case 'update':
        if ($method !== 'POST') {
            json_response(['error' => 'Method not allowed'], 405);
        }
        if (!Auth::check()) {
            json_response(['error' => 'Unauthorized'], 403);
        }

        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (!$name || !$email) {
            json_response(['error' => 'Missing fields'], 400);
        }

        $userId = Auth::user()['id'];
        DB::execute("UPDATE users SET name = ?, email = ? WHERE id = ?", [$name, $email, $userId]);
        json_response(['success' => true, 'message' => 'Profile updated']);
        break;

    /**
     * Alterar senha do usuário logado
     */
    case 'password':
        if ($method !== 'POST') {
            json_response(['error' => 'Method not allowed'], 405);
        }
        if (!Auth::check()) {
            json_response(['error' => 'Unauthorized'], 403);
        }

        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';

        if (!$old || !$new) {
            json_response(['error' => 'Missing fields'], 400);
        }

        $user = Auth::user();
        $data = DB::fetch("SELECT password_hash FROM users WHERE id = ?", [$user['id']]);

        if (!$data || !password_verify($old, $data['password_hash'])) {
            json_response(['error' => 'Old password incorrect'], 400);
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        DB::execute("UPDATE users SET password_hash = ? WHERE id = ?", [$hash, $user['id']]);

        json_response(['success' => true, 'message' => 'Password changed']);
        break;

    /**
     * Apagar usuário (somente admin)
     */
    case 'delete':
        if (!Auth::isRole('admin')) {
            json_response(['error' => 'Unauthorized'], 403);
        }
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_response(['error' => 'Invalid user id'], 400);
        }
        DB::execute("DELETE FROM users WHERE id = ?", [$id]);
        json_response(['success' => true, 'message' => 'User deleted']);
        break;

    default:
        json_response(['error' => 'Invalid action'], 400);
}
