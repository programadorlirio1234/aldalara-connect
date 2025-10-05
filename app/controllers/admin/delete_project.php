<?php 
// app/controller/Admin/delete_project.php

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/db.php';


header('Content-Type: application/json');
Auth::initSession();

if (!Auth::check()) {
    echo json_encode(['status' => 'error', 'message' => 'Você precisa estar logado.']);
    exit;
}

$user = Auth::user();
$input = json_decode(file_get_contents('php://input'), true);
$csrf_token = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$id = intval($input['id'] ?? $_POST['id'] ?? 0);

if (!$csrf_token || !Auth::verifyCsrf($csrf_token)) {
    echo json_encode(['status' => 'error', 'message' => 'Token CSRF inválido']);
    exit;
}

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'ID do projeto não fornecido.']);
    exit;
}

try {
    // Usar transação para garantir consistência
    DB::transaction(function ($pdo) use ($id, $user) {
        // Buscar projeto
        $project = DB::fetchOne("SELECT * FROM projects WHERE id = ?", [$id]);
        if (!$project) {
            throw new Exception("Projeto não encontrado.");
        }

        // Verificar permissão
        if ($user['role'] !== 'admin' && $project['user_id'] != $user['id']) {
            throw new Exception("Você não tem permissão para excluir este projeto.");
        }

        // Remover arquivo associado
        if (!empty($project['upload_id'])) {
            $upload = DB::fetchOne("SELECT path FROM uploads WHERE id = ?", [$project['upload_id']]);
            if ($upload && file_exists(__DIR__ . '/../../../public/' . $upload['path'])) {
                unlink(__DIR__ . '/../../../public/' . $upload['path']);
            }
            DB::execute("DELETE FROM uploads WHERE id = ?", [$project['upload_id']]);
        }

        // Deletar registro do projeto no banco
        DB::execute("DELETE FROM projects WHERE id = ?", [$id]);
    });

    echo json_encode(['status' => 'ok', 'message' => 'Projeto excluído com sucesso!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>