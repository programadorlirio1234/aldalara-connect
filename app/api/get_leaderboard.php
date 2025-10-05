<?php
// app/api/get_leaderboard_data.php
require_once __DIR__ . '/../../config.php';
require_once base_path('lib/db.php');

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = get_db_connection();

    // Buscar os 10 usuários com mais pontos
    $stmt = $pdo->query("
        SELECT 
            u.nome AS user_name,
            COALESCE(SUM(p.pontos), 0) AS total_pontos
        FROM users u
        LEFT JOIN projects p ON p.user_id = u.id
        WHERE u.role = 'student'
        GROUP BY u.id
        ORDER BY total_pontos DESC
        LIMIT 10
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Preparar os dados para o gráfico
    $labels = [];
    $values = [];

    foreach ($rows as $row) {
        $labels[] = $row['user_name'];
        $values[] = (int)$row['total_pontos'];
    }

    // Responder em formato JSON
    echo json_encode([
        'status' => 'ok',
        'labels' => $labels,
        'values' => $values
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Erro ao carregar dados: ' . $e->getMessage()
    ]);
}
?>