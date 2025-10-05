<?php
// app/Views/admin/dashboard.php

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/db.php';


Auth::initSession();
if (!Auth::check()) {
    header('Location: ../../../public/login.php');
    exit;
}

$user = Auth::user();
$user_id = $user['id'];

// Handle AJAX request for user projects table body
if (isset($_GET['action']) && $_GET['action'] == 'get_user_projects') {
    $userProjects = DB::fetchAll("
        SELECT p.id, p.title, p.description, u.filename_original, u.path, p.created_at 
        FROM projects p 
        LEFT JOIN uploads u ON p.upload_id = u.id 
        WHERE p.user_id = ? 
        ORDER BY p.created_at DESC
    ", [$user_id]);
    foreach ($userProjects as $proj) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($proj['title']) . '</td>';
        echo '<td>' . htmlspecialchars($proj['description']) . '</td>';
        if ($proj['filename_original']) {
            echo '<td><a href="' . htmlspecialchars($proj['path']) . '" download>' . htmlspecialchars($proj['filename_original']) . '</a></td>';
        } else {
            echo '<td>Nenhum arquivo</td>';
        }
        echo '<td>';
        echo '<button class="btn btn-view" onclick="window.location.href=\'../../../student/view_project.php?id=' . $proj['id'] . '\'">Visualizar</button> ';
        echo '<button class="btn btn-edit" onclick="openModal(' . $proj['id'] . ')">Editar</button> ';
        echo '<button class="btn btn-delete" onclick="deleteProject(' . $proj['id'] . ')">Excluir</button>';
        echo '</td>';
        echo '</tr>';
    }
    exit;
}

// Pontuação total do usuário
$totalPoints = DB::fetchColumn("
    SELECT
        COALESCE(SUM(CASE WHEN m.id IS NOT NULL THEN 10 ELSE 0 END),0) +
        COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN 20 ELSE 0 END),0) +
        COALESCE(SUM(CASE WHEN f.id IS NOT NULL THEN 5 ELSE 0 END),0) AS points
    FROM users u
    LEFT JOIN uploads m ON u.id = m.user_id
    LEFT JOIN projects p ON u.id = p.user_id
    LEFT JOIN favorites f ON u.id = f.user_id
    WHERE u.id = ?
", [$user_id]);

// Estatísticas gerais
$totalUploads = DB::fetchColumn("SELECT COUNT(*) FROM uploads");
$totalProjects = DB::fetchColumn("SELECT COUNT(*) FROM projects");

// Últimos projetos e materiais
$recentProjects = DB::fetchAll("SELECT id, title, created_at FROM projects ORDER BY created_at DESC LIMIT 5");
$recentMaterials = DB::fetchAll("SELECT id, filename_original, path, created_at FROM uploads ORDER BY created_at DESC LIMIT 5");

// Dados para gráficos de engajamento semanal
$weeklyUploads = DB::fetchAll("
    SELECT DATE(created_at) as day, COUNT(*) as total
    FROM uploads
    WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY day
    ORDER BY day ASC
");
$chartLabels = array_column($weeklyUploads, 'day');
$chartData = array_column($weeklyUploads, 'total');

// Pontuação automática de gamificação (Top 5 usuários)
$topStudents = DB::fetchAll("
    SELECT u.name,
           (COALESCE(SUM(CASE WHEN m.id IS NOT NULL THEN 10 ELSE 0 END),0) +
            COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN 20 ELSE 0 END),0) +
            COALESCE(SUM(CASE WHEN f.id IS NOT NULL THEN 5 ELSE 0 END),0)) AS points
    FROM users u
    LEFT JOIN uploads m ON u.id = m.user_id
    LEFT JOIN projects p ON u.id = p.user_id
    LEFT JOIN favorites f ON u.id = f.user_id
    GROUP BY u.id
    ORDER BY points DESC
    LIMIT 5
");
$leaderboardLabels = array_column($topStudents, 'name');
$leaderboardData = array_column($topStudents, 'points');

// Estatísticas do usuário
$userProjectsCount = DB::fetchColumn("SELECT COUNT(*) FROM projects WHERE user_id = ?", [$user_id]);
$userUploadsCount = DB::fetchColumn("SELECT COUNT(*) FROM uploads WHERE user_id = ?", [$user_id]);

// Buscar projeto específico se ID for fornecido
$project = null;
$comments = [];
$isFavorite = false;
$favoriteCount = 0;
$projectId = $_GET['id'] ?? null;

if ($projectId) {
    $project = DB::fetchOne("
        SELECT p.id, p.title, p.description, p.created_at, u.name as author, up.filename_original, up.path 
        FROM projects p 
        LEFT JOIN users u ON p.user_id = u.id 
        LEFT JOIN uploads up ON p.upload_id = up.id 
        WHERE p.id = ?
    ", [(int)$projectId]);

    if (!$project) {
        die('Projeto não encontrado');
    }

    // Buscar comentários do projeto
    $comments = DB::fetchAll("
        SELECT c.comment, c.created_at, u.name 
        FROM comments c 
        JOIN users u ON c.user_id = u.id
        WHERE c.project_id = ?
        ORDER BY c.created_at ASC
    ", [$projectId]);

    // Verificar se o usuário favoritou o projeto e contar favoritos
    $isFavorite = DB::fetchOne("SELECT * FROM favorites WHERE project_id = ? AND user_id = ?", [$projectId, $user['id']]) ? true : false;
    $favoriteCount = DB::fetchColumn("SELECT COUNT(*) FROM favorites WHERE project_id = ?", [$projectId]);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - AldaLara Connect</title>
    <link rel="stylesheet" href="../../../public/assets/css/main.css">
</head>
<body>
    <header>
        <h1>AldaLara Connect</h1>
        <div class="user-info">
            Olá, <?= htmlspecialchars($user['name']) ?> | <a href="../../../public/profile.php">Perfil</a> |
            <form method="POST" action="../../../public/logout.php" style="display:inline;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </header>

    <section class="hero">
        <div class="hero-slide"></div>
        <div class="hero-slide"></div>
        <div class="hero-slide"></div>
    </section>

    <?php if ($project): ?>
        <section class="project-container">
            <h1 id="projectTitle"><?= htmlspecialchars($project['title']) ?></h1>
            <p><strong>Autor:</strong> <?= htmlspecialchars($project['author']) ?></p>
            <p><strong>Descrição:</strong> <span id="projectDescription"><?= nl2br(htmlspecialchars($project['description'])) ?></span></p>
            <p><strong>Criado em:</strong> <?= htmlspecialchars($project['created_at']) ?></p>
            <?php if ($project['filename_original']): ?>
                <p><strong>Arquivo:</strong> <a id="projectFile" href="<?= htmlspecialchars($project['path']) ?>" download><?= htmlspecialchars($project['filename_original']) ?></a></p>
            <?php endif; ?>
            <p>
                <button id="favoriteBtn" class="btn btn-fav <?= $isFavorite ? 'active' : '' ?>">
                    <?= $isFavorite ? 'Desfavoritar' : 'Favoritar' ?> (<span id="favoriteCount"><?= $favoriteCount ?></span>)
                </button>
                <button class="btn btn-qr" onclick="generateQR('<?= htmlspecialchars("http://$_SERVER[HTTP_HOST]/student/view_project.php?id=$projectId") ?>')">Gerar QR Code</button>
            </p>
            <h2>Comentários</h2>
            <div id="commentsList">
                <?php foreach ($comments as $c): ?>
                    <div class="comment-item">
                        <strong><?= htmlspecialchars($c['name']) ?>:</strong>
                        <p><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
                        <small><?= htmlspecialchars($c['created_at']) ?></small>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($comments)): ?>
                    <p>Nenhum comentário disponível.</p>
                <?php endif; ?>
            </div>
            <h3>Adicionar Comentário</h3>
            <form id="commentForm" class="comment-form">
                <textarea id="commentText" placeholder="Adicionar comentário..." required></textarea>
                <button type="submit">Enviar</button>
            </form>
        </section>
    <?php endif; ?>

    <main class="dashboard">
        <div class="card">
            <h2><?= $totalUploads ?></h2>
            <p>Materiais carregados</p>
        </div>
        <div class="card">
            <h2><?= $totalProjects ?></h2>
            <p>Projetos submetidos</p>
        </div>
        <div class="card">
            <h2>🎓</h2>
            <p>Educação interativa</p>
        </div>
        <div class="card">
            <h2>💡</h2>
            <p>Recursos do projeto</p>
        </div>
        <div class="card">
            <h2><?= $userProjectsCount ?></h2>
            <p>Meus Projetos</p>
        </div>
        <div class="card">
            <h2><?= $userUploadsCount ?></h2>
            <p>Uploads recentes</p>
        </div>
        <div class="card">
            <h2><?= $totalPoints ?></h2>
            <p>Pontuação Total</p>
        </div>
    </main>

    <section style="padding:0 40px;">
        <h2>Últimos Projetos</h2>
        <table>
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Data</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentProjects as $proj): ?>
                    <tr>
                        <td><?= htmlspecialchars($proj['title']) ?></td>
                        <td><?= htmlspecialchars($proj['created_at']) ?></td>
                        <td>
                            <button class="btn btn-view" onclick="window.location.href='../../../student/view_project.php?id=<?= $proj['id'] ?>'">Visualizar</button>
                            <button class="btn btn-qr" onclick="generateQR('<?= htmlspecialchars("http://$_SERVER[HTTP_HOST]/student/view_project.php?id=$proj[id]") ?>')">QR</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2 style="margin-top:40px;">Últimos Materiais</h2>
        <table>
            <thead>
                <tr>
                    <th>Arquivo</th>
                    <th>Data</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentMaterials as $mat): ?>
                    <tr>
                        <td><?= htmlspecialchars($mat['filename_original']) ?></td>
                        <td><?= htmlspecialchars($mat['created_at']) ?></td>
                        <td>
                            <a href="<?= htmlspecialchars($mat['path']) ?>" class="btn btn-view" target="_blank">Visualizar</a>
                            <button class="btn btn-qr" onclick="generateQR('<?= htmlspecialchars($mat['path']) ?>')">QR</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2 style="margin-top:40px;">Meus Projetos</h2>
        <button class="btn btn-view" onclick="openModal()">Novo Projeto</button>
        <table>
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Descrição</th>
                    <th>Arquivo</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody id="projectsTableBody">
                <!-- Populated via AJAX -->
            </tbody>
        </table>
    </section>

    <section class="charts-container">
        <div>
            <canvas id="engagementChart"></canvas>
        </div>
        <div>
            <canvas id="gamificationChart"></canvas>
        </div>
    </section>

    <!-- Modal para Criação/Edição de Projeto -->
    <div id="projectModal">
        <div class="modal-content">
            <h2 id="modalTitle">Novo Projeto</h2>
            <form id="projectForm" enctype="multipart/form-data">
                <input type="hidden" id="projectId" name="id">
                <label>Título:</label>
                <input type="text" id="projectTitle" name="title" required>
                <label>Descrição:</label>
                <textarea id="projectDescription" name="description" required></textarea>
                <label>Arquivo:</label>
                <input type="file" id="projectFile" name="file" accept=".pdf,.docx,.jpg,.png">
                <p id="currentFile" style="display:none;">Arquivo atual: <span></span></p>
                <button type="button" onclick="saveProject()">Salvar</button>
                <button type="button" onclick="closeModal()">Cancelar</button>
            </form>
        </div>
    </div>

    <script>
    // Injetar dados PHP como JSON para o JS
    const chartLabels = <?= json_encode($chartLabels) ?>;
    const chartData = <?= json_encode($chartData) ?>;
    const leaderboardLabels = <?= json_encode($leaderboardLabels) ?>;
    const leaderboardData = <?= json_encode($leaderboardData) ?>;
    </script>
    <script src="../../../public/assets/js/dashboard.js"></script>
</body>
</html>