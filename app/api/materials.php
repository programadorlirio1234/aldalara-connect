<?php
/**
 * api/materials.php
 * 
 * Gestão de materiais (listar, ver, criar, apagar).
 */

// Inclui o config.php para definir BASE_DIR e BASE_URL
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

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

switch ($action) {

    /**
     * Listar materiais de um curso
     */
    case 'list':
        $courseId = intval($_GET['course_id'] ?? 0);
        if ($courseId <= 0) {
            json_response(['error' => 'Invalid course id'], 400);
        }
        $materials = DB::fetchAll(
            "SELECT m.id, m.title, m.description, m.type, m.created_at,
                    u.id AS uploader_id, u.name AS uploader_name,
                    up.filename_original, up.path
             FROM materials m
             LEFT JOIN users u ON m.user_id = u.id
             LEFT JOIN uploads up ON m.upload_id = up.id
             WHERE m.course_id = ?
             ORDER BY m.created_at DESC",
            [$courseId]
        );
        json_response(['success' => true, 'materials' => $materials]);
        break;

    /**
     * Ver detalhes de um material
     */
    case 'view':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_response(['error' => 'Invalid material id'], 400);
        }
        $material = DB::fetch(
            "SELECT m.id, m.title, m.description, m.type, m.created_at,
                    u.id AS uploader_id, u.name AS uploader_name,
                    up.filename_original, up.path
             FROM materials m
             LEFT JOIN users u ON m.user_id = u.id
             LEFT JOIN uploads up ON m.upload_id = up.id
             WHERE m.id = ?",
            [$id]
        );
        if (!$material) {
            json_response(['error' => 'Material not found'], 404);
        }
        json_response(['success' => true, 'material' => $material]);
        break;

    /**
     * Criar material (apenas logados)
     */
    case 'create':
        if ($method !== 'POST') {
            json_response(['error' => 'Method not allowed'], 405);
        }
        if (!Auth::check()) {
            json_response(['error' => 'Unauthorized'], 403);
        }

        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $type        = trim($_POST['type'] ?? 'document'); // pdf, video, etc
        $courseId    = intval($_POST['course_id'] ?? 0);
        $uploadId    = intval($_POST['upload_id'] ?? 0); // já deve existir em uploads

        if (!$title || $courseId <= 0 || $uploadId <= 0) {
            json_response(['error' => 'Missing required fields'], 400);
        }

        $userId = Auth::user()['id'];
        $id = DB::insert(
            "INSERT INTO materials (user_id, course_id, upload_id, title, description, type, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$userId, $courseId, $uploadId, $title, $description, $type]
        );

        if ($id > 0) {
            json_response(['success' => true, 'message' => 'Material created', 'id' => $id]);
        } else {
            json_response(['error' => 'Failed to create material'], 500);
        }
        break;

    /**
     * Apagar material (apenas dono ou admin)
     */
    case 'delete':
        if (!Auth::check()) {
            json_response(['error' => 'Unauthorized'], 403);
        }
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_response(['error' => 'Invalid material id'], 400);
        }

        $material = DB::fetch("SELECT user_id, upload_id FROM materials WHERE id = ?", [$id]);
        if (!$material) {
            json_response(['error' => 'Material not found'], 404);
        }

        $user = Auth::user();
        if ($user['id'] !== $material['user_id'] && $user['role'] !== 'admin') {
            json_response(['error' => 'Forbidden'], 403);
        }

        DB::transaction(function() use ($id, $material) {
            DB::execute("DELETE FROM materials WHERE id = ?", [$id]);
            DB::execute("DELETE FROM uploads WHERE id = ?", [$material['upload_id']]);
        });

        json_response(['success' => true, 'message' => 'Material deleted']);
        break;

    default:
        json_response(['error' => 'Invalid action'], 400);
}
