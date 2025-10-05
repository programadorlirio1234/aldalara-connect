<?php
// public/toggle_favorite.php

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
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

if (!isset($data['project_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Projeto não especificado']);
    exit;
}

$projectId = (int)$data['project_id'];

// Verificar se o projeto existe
$projectExists = DB::fetchColumn("SELECT COUNT(*) FROM projects WHERE id = ?", [$projectId]);
if (!$projectExists) {
    echo json_encode(['status' => 'error', 'message' => 'Projeto não encontrado']);
    exit;
}

// Usar transação para garantir consistência
try {
    DB::transaction(function ($pdo) use ($user, $projectId, &$status) {
        $favorite = DB::fetchOne("SELECT * FROM favorites WHERE project_id = ? AND user_id = ?", [$projectId, $user['id']]);

        if ($favorite) {
            // Remover favorito
            DB::execute("DELETE FROM favorites WHERE id = ?", [$favorite['id']]);
            $status = 'removed';
        } else {
            // Adicionar favorito
            DB::insert("INSERT INTO favorites (user_id, project_id, created_at) VALUES (?, ?, NOW())", [$user['id'], $projectId]);
            $status = 'added';
        }
    });

    // Contagem de favoritos
    $favoriteCount = DB::fetchColumn("SELECT COUNT(*) FROM favorites WHERE project_id = ?", [$projectId]);

    echo json_encode([
        'status' => 'ok',
        'action' => $status,
        'favoriteCount' => $favoriteCount,
        'message' => $status === 'added' ? 'Favorito adicionado' : 'Favorito removido'
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erro ao atualizar favorito: ' . $e->getMessage()]);
}
?>