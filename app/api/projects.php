<?php
/**
 * api/projects.php
 * 
 * Endpoints para gestão de projetos submetidos por estudantes
 * Dependências: lib/db.php, lib/auth.php, lib/files.php, lib/utils.php
 */

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/db.php';
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/files.php';
require_once BASE_DIR . 'lib/utils.php';


Auth::initSession();
header('Content-Type: application/json');

// Helper de resposta JSON
function json_response($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

// Verifica método HTTP
$method = $_SERVER['REQUEST_METHOD'];

// ======================== GET - listar projetos ========================
if ($method === 'GET') {
    if (!Auth::check()) {
        json_response(['error' => 'Unauthorized'], 403);
    }

    $user = Auth::user();

    if ($user['role'] === 'admin') {
        $projects = DB::fetchAll(
            "SELECT p.id, p.title, p.description, p.file_internal, p.file_original, p.user_id, u.name AS user_name, p.created_at
             FROM projects p
             LEFT JOIN users u ON u.id = p.user_id
             ORDER BY p.created_at DESC"
        );
    } else {
        $projects = DB::fetchAll(
            "SELECT id, title, description, file_internal, file_original, created_at
             FROM projects
             WHERE user_id = ?
             ORDER BY created_at DESC",
            [$user['id']]
        );
    }

    json_response([
        'success' => true,
        'count'   => count($projects),
        'projects'=> $projects
    ]);
}

// ======================== POST - submeter projeto ========================
if ($method === 'POST') {
    if (!Auth::check()) {
        json_response(['error' => 'Unauthorized'], 403);
    }

    $user = Auth::user();

    if (!isset($_POST['title'], $_POST['description'], $_FILES['file'])) {
        json_response(['error' => 'Missing parameters'], 400);
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $file = $_FILES['file'];

    // Validação básica
    if (empty($title) || empty($description)) {
        json_response(['error' => 'Title and description cannot be empty'], 400);
    }

    if (!Files::validate($file)) {
        json_response(['error' => 'Invalid file type or size'], 400);
    }

    $upload = Files::upload($file, 'projects');
    if (!$upload) {
        json_response(['error' => 'File upload failed'], 500);
    }

    $projectId = DB::insert(
        "INSERT INTO projects (user_id, title, description, file_internal, file_original, created_at) 
         VALUES (?, ?, ?, ?, ?, NOW())",
        [$user['id'], $title, $description, $upload['internal'], $upload['original']]
    );

    json_response([
        'success' => true,
        'project_id' => $projectId,
        'file_url' => Files::url($upload['internal'], 'projects')
    ], 201);
}

// ======================== DELETE - remover projeto ========================
if ($method === 'DELETE') {
    parse_str(file_get_contents("php://input"), $deleteVars);

    if (!Auth::check()) {
        json_response(['error' => 'Unauthorized'], 403);
    }

    $user = Auth::user();

    if (!isset($deleteVars['id'])) {
        json_response(['error' => 'Missing project ID'], 400);
    }

    $projectId = (int)$deleteVars['id'];
    $project = DB::fetch("SELECT * FROM projects WHERE id = ?", [$projectId]);

    if (!$project) {
        json_response(['error' => 'Project not found'], 404);
    }

    // Só admin ou dono podem deletar
    if ($user['role'] !== 'admin' && $project['user_id'] !== $user['id']) {
        json_response(['error' => 'Forbidden'], 403);
    }

    // Remove arquivo físico
    Files::remove($project['file_internal'], 'projects');

    // Remove registro DB
    DB::execute("DELETE FROM projects WHERE id = ?", [$projectId]);

    json_response(['success' => true, 'message' => 'Project deleted']);
}

// ======================== MÉTODO NÃO SUPORTADO ========================
json_response(['error' => 'Method not allowed'], 405);
