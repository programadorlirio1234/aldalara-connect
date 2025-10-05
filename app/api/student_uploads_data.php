<?php
// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/db.php';


Auth::initSession();

if (!Auth::check() || Auth::user()['role'] !== 'student') {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit;
}

header('Content-Type: application/json');

$pdo = get_db_connection();
$user = Auth::user();
$studentId = $user['id'];

// Contar uploads dos últimos 7 dias
$stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as dia, 
        COUNT(*) as total
    FROM projects
    WHERE user_id = ? 
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY dia
    ORDER BY dia ASC
");
$stmt->execute([$studentId]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Garantir que todos os 7 dias apareçam, mesmo com 0 uploads
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $days[$d] = 0;
}

foreach ($data as $row) {
    $days[$row['dia']] = (int)$row['total'];
}

echo json_encode([
    'labels' => array_keys($days),
    'data' => array_values($days)
]);
