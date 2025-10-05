<?php
// app/Views/student/student_dashboard.php
require_once __DIR__ . '/../../../config.php'; // Include config.php first with direct path
require_once base_path('lib/auth.php');
require_once base_path('lib/db.php');

Auth::initSession();

if (!Auth::check() || Auth::user()['role'] !== 'student') {
    header('Location: ' . site_url('public/login.php'));
    exit;
}

$user = Auth::user();
$studentId = $user['id'];

$pdo = get_db_connection();

$stmt = $pdo->prepare("SELECT * FROM projects WHERE user_id = ?");
$stmt->execute([$studentId]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalProjects = count($projects);
$totalApproved = count(array_filter($projects, fn($p) => $p['status'] === 'approved'));
$totalPending = count(array_filter($projects, fn($p) => $p['status'] === 'pending'));

// Gamificação - badges
$badges = [
    ['name' => 'Primeiro Projeto', 'icon' => '🏆', 'earned' => $totalProjects > 0],
    ['name' => 'Projetos Aprovados', 'icon' => '🎯', 'earned' => $totalApproved > 0],
    ['name' => 'Persistente', 'icon' => '🔥', 'earned' => $totalPending === 0 && $totalProjects > 0]
];

$commentStmt = $pdo->prepare("
    SELECT c.comment, u.nome as professor_name, p.title as project_title
    FROM comments c
    JOIN users u ON c.user_id = u.id
    JOIN projects p ON c.project_id = p.id
    WHERE p.user_id = ? AND u.role = 'professor'
    ORDER BY c.created_at DESC
    LIMIT 5
");
$commentStmt->execute([$studentId]);
$comments = $commentStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <title>Painel do Aluno - AldaLara Connect</title>
    <link rel="stylesheet" href="<?= site_url('public/assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= site_url('public/assets/css/student_dashboard.css') ?>">
</head>

<body>
    <header>
        <h1>Painel do Aluno</h1>
        <div>
            Olá, <?= htmlspecialchars($user['name']) ?> |
            <form method="POST" action="<?= site_url('public/logout.php') ?>" style="display:inline;">
                <button type="submit" class="btn btn-logout">Logout</button>
            </form>
        </div>
    </header>

    <section class="cards">
        <div class="card">
            <h2><?= $totalProjects ?></h2>
            <p>Meus Projetos</p>
        </div>
        <div class="card">
            <h2><?= $totalApproved ?></h2>
            <p>Aprovados</p>
        </div>
        <div class="card">
            <h2><?= $totalPending ?></h2>
            <p>Pendentes</p>
        </div>
    </section>

    <section style="padding:0 40px;">
        <h2>Meus Projetos</h2>
        <table>
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Descrição</th>
                    <th>Arquivo</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['title']) ?></td>
                        <td><?= htmlspecialchars($p['description']) ?></td>
                        <td>
                            <?php if (!empty($p['filename_original'])): ?>
                                <a href="<?= htmlspecialchars($p['path']) ?>" download class="btn btn-download"><?= htmlspecialchars($p['filename_original']) ?></a>
                            <?php else: ?>
                                Nenhum
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($p['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2>Badges Conquistadas</h2>
        <div class="badges">
            <?php foreach ($badges as $b): ?>
                <div class="badge <?= $b['earned'] ? 'earned' : '' ?>">
                    <span style="font-size:28px"><?= $b['icon'] ?></span>
                    <h3><?= htmlspecialchars($b['name']) ?></h3>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section>
        <h2>Ranking (Gamificação)</h2>
        <canvas id="gamificationChart"></canvas>
    </section>

    <section>
        <h2>Uploads dos Últimos 7 Dias</h2>
        <canvas id="uploadsChart"></canvas>
    </section>

    <section>
        <h2>Comentários Recentes do Professor</h2>
        <div class="comments">
            <?php foreach ($comments as $c): ?>
                <div class="comment-card">
                    <strong><?= htmlspecialchars($c['professor_name']) ?></strong> sobre <em><?= htmlspecialchars($c['project_title']) ?></em>:
                    <p><?= htmlspecialchars($c['comment']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
        const API_LEADERBOARD = "<?= site_url('app/api/get_leaderboard_data.php') ?>";
        const API_UPLOADS = "<?= site_url('app/api/student_uploads_data.php') ?>";
    </script>
    <script src="<?= site_url('public/assets/js/student_dashboard.js') ?>"></script>
</body>

</html>