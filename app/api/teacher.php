<?php
/**
 * api/teacher.php
 * 
 * API endpoints for professors to manage classes and grades.
 * Actions: list_classes (GET), list_grades (GET), save_grade (POST), delete_grade (POST)
 */

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/db.php';


header('Content-Type: application/json; charset=utf-8');

// Helper para resposta JSON
function json_response($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

Auth::initSession();

if (!Auth::check() || !Auth::isRole('professor')) {
    json_response(['error' => 'Acesso negado'], 403);
}

$user = Auth::user();
$action = $_GET['action'] ?? null;

$method = $_SERVER['REQUEST_METHOD'];

// Validação do CSRF para endpoints POST
if ($method === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!Auth::verifyCsrf($csrf_token)) {
        json_response(['error' => 'Token CSRF inválido'], 403);
    }
}

switch ($action) {
    case 'list_classes':
        if ($method !== 'GET') {
            json_response(['error' => 'Método não permitido'], 405);
        }

        $classes = DB::fetchAll("
            SELECT c.id, c.name, COUNT(cs.student_id) AS student_count
            FROM classes c
            LEFT JOIN class_students cs ON c.id = cs.class_id
            WHERE c.teacher_id = ?
            GROUP BY c.id, c.name
            ORDER BY c.name ASC
        ", [$user['id']]);

        json_response(['success' => true, 'classes' => $classes]);
        break;

    case 'list_grades':
        if ($method !== 'GET') {
            json_response(['error' => 'Método não permitido'], 405);
        }

        $class_id = intval($_GET['class_id'] ?? 0);
        if (!$class_id) {
            json_response(['error' => 'ID da turma inválido'], 400);
        }

        // Verificar se turma pertence ao professor
        $class = DB::fetchOne("SELECT id FROM classes WHERE id = ? AND teacher_id = ?", [$class_id, $user['id']]);
        if (!$class) {
            json_response(['error' => 'Turma não encontrada ou sem permissão'], 403);
        }

        $grades = DB::fetchAll("
            SELECT u.id, u.name, u.email, g.grade
            FROM users u
            JOIN class_students cs ON u.id = cs.student_id
            LEFT JOIN grades g ON g.student_id = u.id AND g.class_id = ?
            WHERE cs.class_id = ? AND u.role = 'student'
            ORDER BY u.name ASC
        ", [$class_id, $class_id]);

        json_response(['success' => true, 'students' => $grades]);
        break;

    case 'save_grade':
        if ($method !== 'POST') {
            json_response(['error' => 'Método não permitido'], 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $student_id = intval($input['student_id'] ?? 0);
        $class_id = intval($input['class_id'] ?? 0);
        $grade = floatval($input['grade'] ?? -1);

        if (!$student_id || !$class_id || $grade < 0 || $grade > 100) {
            json_response(['error' => 'Dados inválidos. Nota deve estar entre 0 e 100.'], 400);
        }

        // Verificar se turma pertence ao professor
        $class = DB::fetchOne("SELECT id FROM classes WHERE id = ? AND teacher_id = ?", [$class_id, $user['id']]);
        if (!$class) {
            json_response(['error' => 'Turma não encontrada ou sem permissão'], 403);
        }

        // Verificar se aluno pertence à turma
        $student = DB::fetchOne("SELECT u.id FROM users u JOIN class_students cs ON u.id = cs.student_id WHERE u.id = ? AND cs.class_id = ? AND u.role = 'student'", [$student_id, $class_id]);
        if (!$student) {
            json_response(['error' => 'Aluno não encontrado na turma'], 403);
        }

        try {
            $exists = DB::fetchOne("SELECT id FROM grades WHERE student_id = ? AND class_id = ?", [$student_id, $class_id]);
            if ($exists) {
                DB::execute("UPDATE grades SET grade = ? WHERE student_id = ? AND class_id = ?", [$grade, $student_id, $class_id]);
                json_response(['success' => true, 'message' => 'Nota atualizada com sucesso']);
            } else {
                DB::insert("INSERT INTO grades (student_id, class_id, grade, created_at) VALUES (?, ?, ?, NOW())", [$student_id, $class_id, $grade]);
                json_response(['success' => true, 'message' => 'Nota adicionada com sucesso']);
            }
        } catch (Exception $e) {
            json_response(['error' => 'Erro ao salvar nota: ' . $e->getMessage()], 500);
        }
        break;

    case 'delete_grade':
        if ($method !== 'POST') {
            json_response(['error' => 'Método não permitido'], 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $student_id = intval($input['student_id'] ?? 0);
        $class_id = intval($input['class_id'] ?? 0);

        if (!$student_id || !$class_id) {
            json_response(['error' => 'Dados inválidos'], 400);
        }

        // Verificar se turma pertence ao professor
        $class = DB::fetchOne("SELECT id FROM classes WHERE id = ? AND teacher_id = ?", [$class_id, $user['id']]);
        if (!$class) {
            json_response(['error' => 'Turma não encontrada ou sem permissão'], 403);
        }

        // Verificar se aluno pertence à turma
        $student = DB::fetchOne("SELECT u.id FROM users u JOIN class_students cs ON u.id = cs.student_id WHERE u.id = ? AND cs.class_id = ? AND u.role = 'student'", [$student_id, $class_id]);
        if (!$student) {
            json_response(['error' => 'Aluno não encontrado na turma'], 403);
        }

        try {
            $affected = DB::execute("DELETE FROM grades WHERE student_id = ? AND class_id = ?", [$student_id, $class_id]);
            if ($affected > 0) {
                json_response(['success' => true, 'message' => 'Nota excluída com sucesso']);
            } else {
                json_response(['error' => 'Nota não encontrada'], 404);
            }
        } catch (Exception $e) {
            json_response(['error' => 'Erro ao excluir nota: ' . $e->getMessage()], 500);
        }
        break;

    default:
        json_response(['error' => 'Ação inválida'], 400);
}
?>