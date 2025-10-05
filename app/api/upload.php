<?php
/**
 * api/upload.php
 * 
 * Upload e gestão de ficheiros.
 */

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/db.php';
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/utils.php';


header('Content-Type: application/json; charset=utf-8');

function json_response($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// ✅ LISTAR UPLOADS
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!Auth::check()) {
        json_response(['error' => 'Unauthorized'], 403);
    }

    $user = Auth::user();

    if ($user['type'] === 'admin') {
        $uploads = DB::fetchAll("SELECT * FROM uploads ORDER BY created_at DESC");
    } else {
        $uploads = DB::fetchAll(
            "SELECT * FROM uploads WHERE user_id = ? ORDER BY created_at DESC",
            [$user['id']]
        );
    }

    json_response([
        'success' => true,
        'count'   => count($uploads),
        'uploads' => $uploads
    ]);
}

// ✅ UPLOAD DE FICHEIROS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::check()) {
        json_response(['error' => 'Unauthorized'], 403);
    }

    $usage = $_POST['usage'] ?? 'other';

    if (!isset($_FILES['file'])) {
        json_response(['error' => 'No file uploaded'], 400);
    }

    $file = $_FILES['file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        json_response(['error' => 'Upload failed', 'code' => $file['error']], 400);
    }

    // 🔎 validações
    $allowedMime = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/gif',
        'video/mp4',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];
    $maxSize = 50 * 1024 * 1024; // 50 MB

    if (!in_array($file['type'], $allowedMime)) {
        json_response(['error' => 'File type not allowed'], 400);
    }
    if ($file['size'] > $maxSize) {
        json_response(['error' => 'File too large'], 400);
    }

    // 🔐 diretório
    $uploadDir = __DIR__ . '/../storage/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // 🔧 nome interno
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $internalName = uniqid('upl_', true) . '.' . $ext;
    $path = $uploadDir . $internalName;

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        json_response(['error' => 'Failed to save file'], 500);
    }

    // 💾 salvar BD
    $userId = Auth::user()['id'];
    $id = DB::insert(
        "INSERT INTO uploads (user_id, filename_original, filename_internal, mime, path, size, usage, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
        [
            $userId,
            $file['name'],
            $internalName,
            $file['type'],
            'storage/uploads/' . $internalName,
            $file['size'],
            $usage
        ]
    );

    if ($id > 0) {
        json_response([
            'success' => true,
            'message' => 'Upload successful',
            'upload_id' => $id,
            'file' => [
                'name' => $file['name'],
                'mime' => $file['type'],
                'size' => $file['size'],
                'url'  => '/storage/uploads/' . $internalName
            ]
        ]);
    } else {
        json_response(['error' => 'Failed to register upload'], 500);
    }
}

// ✅ DELETE DE FICHEIRO
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if (!Auth::check()) {
        json_response(['error' => 'Unauthorized'], 403);
    }

    // Lê dados do corpo JSON
    $input = json_decode(file_get_contents('php://input'), true);
    $uploadId = $input['id'] ?? null;

    if (!$uploadId) {
        json_response(['error' => 'Missing upload ID'], 400);
    }

    $user = Auth::user();

    // Verificar se o upload pertence ao utilizador (ou admin)
    $upload = DB::fetchOne("SELECT * FROM uploads WHERE id = ?", [$uploadId]);
    if (!$upload) {
        json_response(['error' => 'Upload not found'], 404);
    }

    if ($user['type'] !== 'admin' && $upload['user_id'] != $user['id']) {
        json_response(['error' => 'Permission denied'], 403);
    }

    // Apagar ficheiro físico
    $filePath = __DIR__ . '/../' . $upload['path'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }

    // Apagar da BD
    $deleted = DB::execute("DELETE FROM uploads WHERE id = ?", [$uploadId]);

    if ($deleted) {
        json_response(['success' => true, 'message' => 'Upload deleted']);
    } else {
        json_response(['error' => 'Failed to delete upload'], 500);
    }
}

json_response(['error' => 'Method not allowed'], 405);
