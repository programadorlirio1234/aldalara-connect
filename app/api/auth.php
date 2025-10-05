<?php
/**
 * api/auth.php
 * Endpoints: POST /login, POST /register, POST /logout, GET /me
 */
require_once __DIR__ . '/../../config/config.php';
require_once BASE_DIR . 'lib/db.php';
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/utils.php';


header('Content-Type: application/json; charset=utf-8');

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

Auth::initSession();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

// Ler JSON cru em requisições POST (suporte a fetch/axios)
if ($method === 'POST' && empty($_POST)) {
    $json = json_decode(file_get_contents('php://input'), true);
    if (is_array($json)) {
        $_POST = $json;
    }
}

// Valida CSRF apenas em ações críticas
if ($method === 'POST' && in_array($action, ['register', 'logout'])) {
    $csrf_token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!Auth::verifyCsrf($csrf_token)) {
        json_response(['error' => 'Token CSRF inválido'], 403);
    }
}

switch ($action) {
    /**
     * ======================
     * Registro de usuário
     * ======================
     */
    case 'register':
        if ($method !== 'POST') json_response(['error' => 'Método não permitido'], 405);

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = strtolower(trim($_POST['role'] ?? 'student'));

        if (!$name || !$email || !$password) {
            json_response(['error' => 'Campos obrigatórios ausentes'], 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_response(['error' => 'Email inválido'], 400);
        }
        if (strlen($password) < 6) {
            json_response(['error' => 'Senha deve ter pelo menos 6 caracteres'], 400);
        }
        if (!in_array($role, Auth::VALID_ROLES)) {
            json_response(['error' => 'Role inválida'], 400);
        }

        $existingUser = DB::fetch("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existingUser) {
            json_response(['error' => 'Email já registrado'], 409);
        }

        // Apenas admin logado pode criar outro admin
        if ($role === 'admin' && !Auth::isRole('admin')) {
            json_response(['error' => 'Permissão negada para criar admin'], 403);
        }

        if (Auth::register($name, $email, $password, $role)) {
            json_response(['success' => true, 'message' => 'Usuário registrado com sucesso']);
        } else {
            json_response(['error' => 'Falha ao registrar usuário'], 500);
        }
        break;

    /**
     * ======================
     * Login de usuário
     * ======================
     */
    case 'login':
        if ($method !== 'POST') json_response(['error' => 'Método não permitido'], 405);

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            json_response(['error' => 'Email e senha são obrigatórios'], 400);
        }

        if (Auth::login($email, $password)) {
            $user = Auth::user();

            // Corrigir role nula (definir student como padrão)
            if (empty($user['role']) || !in_array($user['role'], Auth::VALID_ROLES)) {
                $user['role'] = 'student';
            }

            json_response([
                'status'     => 'success',
                'message'    => 'Login bem-sucedido',
                'user'       => $user,
                'role'       => $user['role'],
                'csrf_token' => Auth::csrfToken()
            ]);
        } else {
            json_response(['error' => 'Email ou senha incorretos'], 401);
        }
        break;

    /**
     * ======================
     * Logout
     * ======================
     */
    case 'logout':
        if ($method !== 'POST') json_response(['error' => 'Método não permitido'], 405);
        Auth::logout();
        json_response(['success' => true, 'message' => 'Deslogado com sucesso']);
        break;

    /**
     * ======================
     * Me (usuário logado)
     * ======================
     */
    case 'me':
        if ($method !== 'GET') json_response(['error' => 'Método não permitido'], 405);
        if (!Auth::check()) {
            json_response(['error' => 'Não autenticado'], 401);
        }

        $user = Auth::user();

        // Corrigir role nula
        if ($user && (empty($user['role']) || !in_array($user['role'], Auth::VALID_ROLES))) {
            $user['role'] = $_SESSION['role'] ?? 'student';
        }

        json_response([
            'success'    => true,
            'user'       => $user,
            'csrf_token' => Auth::csrfToken()
        ]);
        break;

    default:
        json_response(['error' => 'Ação inválida'], 400);
}