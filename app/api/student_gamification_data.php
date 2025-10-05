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

// Ranking dos 5 melhores alunos com mais pontos
$stmt = $pdo->query("
    SELECT u.name, up.points 
    FROM users u
    JOIN user_points up ON u.id = up.user_id
    WHERE u.role = 'student'
    ORDER BY up.points DESC
    LIMIT 5
");

$leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = array_column($leaderboard, 'name');
$data = array_column($leaderboard, 'points');

echo json_encode([
    'labels' => $labels,
    'data' => $data
]);
