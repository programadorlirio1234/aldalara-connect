<?php
// public/get_dashboard_data.php
require_once __DIR__ . '/../../config/config.php'; // define BASE_DIR
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/db.php';


header('Content-Type: application/json');
Auth::initSession();

if (!Auth::check()) {
    echo json_encode(['status' => 'error', 'message' => 'Usuário não logado']);
    exit;
}

$user = Auth::user();

try {
    // Total uploads e projetos
    $totalUploads = DB::fetchColumn("SELECT COUNT(*) FROM uploads");
    $totalProjects = DB::fetchColumn("SELECT COUNT(*) FROM projects");

    // Pontuação do usuário atual (10 pts por upload, 20 pts por projeto, 5 pts por favorito)
    $userPoints = DB::fetchColumn("
        SELECT (
            COALESCE(SUM(CASE WHEN m.id IS NOT NULL THEN 10 ELSE 0 END), 0) +
            COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN 20 ELSE 0 END), 0) +
            COALESCE(SUM(CASE WHEN f.id IS NOT NULL THEN 5 ELSE 0 END), 0)
        ) AS points
        FROM users u
        LEFT JOIN uploads m ON u.id = m.user_id
        LEFT JOIN projects p ON u.id = p.user_id
        LEFT JOIN favorites f ON u.id = f.user_id
        WHERE u.id = ?
    ", [$user['id']]);

    // Contagem de projetos e uploads do usuário
    $userProjectsCount = DB::fetchColumn("SELECT COUNT(*) FROM projects WHERE user_id = ?", [$user['id']]);
    $userUploadsCount = DB::fetchColumn("SELECT COUNT(*) FROM uploads WHERE user_id = ?", [$user['id']]);

    // Top 5 usuários (gamificação)
    $topUsers = DB::fetchAll("
        SELECT u.name,
               (
                   COALESCE(SUM(CASE WHEN m.id IS NOT NULL THEN 10 ELSE 0 END), 0) +
                   COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN 20 ELSE 0 END), 0) +
                   COALESCE(SUM(CASE WHEN f.id IS NOT NULL THEN 5 ELSE 0 END), 0)
               ) AS points
        FROM users u
        LEFT JOIN uploads m ON u.id = m.user_id
        LEFT JOIN projects p ON u.id = p.user_id
        LEFT JOIN favorites f ON u.id = f.user_id
        GROUP BY u.id
        ORDER BY points DESC
        LIMIT 5
    ");

    // Últimos 5 comentários
    $recentComments = DB::fetchAll("
        SELECT c.comment, c.created_at, u.name AS user_name, p.title AS project_title
        FROM comments c
        LEFT JOIN users u ON c.user_id = u.id
        LEFT JOIN projects p ON c.project_id = p.id
        ORDER BY c.created_at DESC
        LIMIT 5
    ");

    // Engajamento semanal
    $weeklyUploads = DB::fetchAll("
        SELECT DATE(created_at) as day, COUNT(*) as total
        FROM uploads
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY day
        ORDER BY day ASC
    ");

    echo json_encode([
        'status' => 'ok',
        'data' => [
            'user_points' => $userPoints,
            'total_uploads' => $totalUploads,
            'total_projects' => $totalProjects,
            'user_projects_count' => $userProjectsCount,
            'user_uploads_count' => $userUploadsCount,
            'top_users' => $topUsers,
            'recent_comments' => $recentComments,
            'weekly_uploads' => $weeklyUploads
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
