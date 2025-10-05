<?php
// public/add_comment.php
require_once __DIR__ . '/../../config/config.php'; // carrega BASE_DIR
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/db.php';


header('Content-Type: application/json');
Auth::initSession();

if (!Auth::check()) {
    echo json_encode(['status' => 'error', 'message' => 'Usuário não autenticado']);
    exit;
}

$user = Auth::user();

// Receber dados JSON do Axios
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['project_id'], $data['comment']) || empty(trim($data['comment']))) {
    echo json_encode(['status' => 'error', 'message' => 'Dados inválidos']);
    exit;
}

$projectId = (int)$data['project_id'];
$comment = trim($data['comment']);

// Verificar se o projeto existe
$projectExists = DB::fetchColumn("SELECT COUNT(*) FROM projects WHERE id = ?", [$projectId]);
if (!$projectExists) {
    echo json_encode(['status' => 'error', 'message' => 'Projeto não encontrado']);
    exit;
}

// Inserir comentário usando transação
try {
    DB::transaction(function ($pdo) use ($user, $projectId, $comment) {
        DB::insert(
            "INSERT INTO comments (user_id, project_id, comment, created_at) VALUES (?, ?, ?, NOW())",
            [$user['id'], $projectId, $comment]
        );
    });
    echo json_encode(['status' => 'ok', 'message' => 'Comentário adicionado com sucesso']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erro ao adicionar comentário: ' . $e->getMessage()]);
}
?>