<?php
// public/save_project.php

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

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

$id = $_POST['id'] ?? '';
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$file = $_FILES['file'] ?? null;

if (!$title) {
    echo json_encode(['status' => 'error', 'message' => 'O título do projeto é obrigatório.']);
    exit;
}

try {
    $upload_id = null;
    if ($file && $file['tmp_name']) {
        // Validação de tipo de arquivo
        $allowedTypes = [
            'image/jpeg',
            'image/png',
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip'
        ];
        $maxSize = 10 * 1024 * 1024; // 10 MB

        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception("Tipo de arquivo não permitido. Permitidos: jpg, png, pdf, docx, zip");
        }
        if ($file['size'] > $maxSize) {
            throw new Exception("Arquivo excede o tamanho máximo permitido (10MB).");
        }

        // Sanitizar nome do arquivo
        $safeName = preg_replace("/[^a-zA-Z0-9_\-\.]/", "_", basename($file['name']));
        $filename = time() . '_' . $safeName;

        // Criar pasta do usuário se não existir
        $userFolder = __DIR__ . '/uploads/user_' . $user['id'];
        if (!is_dir($userFolder)) {
            mkdir($userFolder, 0755, true);
        }

        $target = $userFolder . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new Exception("Erro ao mover arquivo.");
        }

        // Inserir registro do upload no banco
        $upload_id = DB::insert(
            "INSERT INTO uploads (user_id, filename_original, filename_internal, mime, path, size, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$user['id'], $file['name'], $filename, $file['type'], 'Uploads/user_' . $user['id'] . '/' . $filename, $file['size']]
        );
    }

    // Usar transação para garantir consistência
    DB::transaction(function ($pdo) use ($id, $title, $description, $upload_id, $user) {
        if ($id) {
            // Atualizar projeto existente
            $project = DB::fetchOne("SELECT * FROM projects WHERE id = ?", [$id]);
            if (!$project) {
                throw new Exception("Projeto não encontrado.");
            }
            if ($user['role'] !== 'admin' && $project['user_id'] != $user['id']) {
                throw new Exception("Você não tem permissão para editar este projeto.");
            }

            $params = [$title, $description];
            $sql = "UPDATE projects SET title = ?, description = ?";
            if ($upload_id !== null) {
                $sql .= ", upload_id = ?";
                $params[] = $upload_id;

                // Remover arquivo antigo, se houver
                if ($project['upload_id']) {
                    $old_upload = DB::fetchOne("SELECT path FROM uploads WHERE id = ?", [$project['upload_id']]);
                    if ($old_upload && file_exists(__DIR__ . '/' . $old_upload['path'])) {
                        unlink(__DIR__ . '/' . $old_upload['path']);
                    }
                    DB::execute("DELETE FROM uploads WHERE id = ?", [$project['upload_id']]);
                }
            }
            $params[] = $id;
            DB::execute($sql . " WHERE id = ?", $params);
        } else {
            // Criar novo projeto
            DB::insert(
                "INSERT INTO projects (user_id, title, description, upload_id, created_at) VALUES (?, ?, ?, ?, NOW())",
                [$user['id'], $title, $description, $upload_id]
            );
        }
    });

    echo json_encode(['status' => 'ok', 'message' => $id ? 'Projeto atualizado com sucesso!' : 'Projeto criado com sucesso!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>