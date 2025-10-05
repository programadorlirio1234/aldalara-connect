<?php
// app/Views/teacher/view_project.php
require_once __DIR__ . '/../../../config.php'; // Include config.php first with direct path
require_once base_path('lib/auth.php');
require_once base_path('lib/db.php');

Auth::initSession();
if (!Auth::check()) {
    header('Location: ' . site_url('public/login.php'));
    exit;
}

$user = Auth::user();

if (!isset($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Projeto não especificado.'
    ]);
    exit;
}

$projectId = (int) $_GET['id'];

try {
    // Buscar informações do projeto
    $project = DB::fetchOne("
        SELECT p.*, u.nome as author, up.filename_original, up.path 
        FROM projects p 
        LEFT JOIN users u ON p.user_id = u.id 
        LEFT JOIN uploads up ON p.upload_id = up.id 
        WHERE p.id = ?
    ", [$projectId]);

    if (!$project) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Projeto não encontrado.'
        ]);
        exit;
    }

    // Retornar JSON para requisições AJAX
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'id' => $project['id'],
            'title' => $project['title'],
            'description' => $project['description'],
            'filename_original' => $project['filename_original'],
            'path' => $project['path'],
            'author' => $project['author'],
            'created_at' => $project['created_at']
        ]);
        exit;
    }

    // Materiais do projeto
    $materials = DB::fetchAll(
        "SELECT * FROM uploads WHERE id = ? ORDER BY created_at DESC",
        [$project['upload_id']]
    );

    // Verificar se o projeto é favorito
    $isFavorite = DB::fetchColumn(
        "SELECT COUNT(*) FROM favorites WHERE user_id = ? AND project_id = ?",
        [$user['id'], $projectId]
    ) > 0;

    // Contagem de favoritos
    $favoriteCount = DB::fetchColumn("SELECT COUNT(*) FROM favorites WHERE project_id = ?", [$projectId]);

    // Comentários do projeto
    $comments = DB::fetchAll("
        SELECT c.id, c.comment, c.created_at, u.nome 
        FROM comments c 
        JOIN users u ON c.user_id = u.id 
        WHERE c.project_id = ? 
        ORDER BY c.created_at ASC
    ", [$projectId]);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Erro ao acessar o banco de dados: ' . $e->getMessage()
    ]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($project['title']) ?> - Projeto</title>
    <link rel="stylesheet" href="<?= site_url('public/assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= site_url('public/assets/css/student_view_project.css') ?>">
</head>

<body>
    <header>
        <h1><?= htmlspecialchars($project['title']) ?></h1>
        <div class="user-info">
            Olá, <?= htmlspecialchars($user['nome']) ?> |
            <a href="<?= site_url('public/dashboard.php') ?>">Dashboard</a> |
            <a href="<?= site_url('public/manage_projects.php') ?>">Gerenciar Projetos</a> |
            <a href="<?= site_url('public/profile.php') ?>">Perfil</a> |
            <form method="POST" action="<?= site_url('public/logout.php') ?>" style="display:inline;">
                <button type="submit" class="btn btn-logout">Logout</button>
            </form>
        </div>
    </header>

    <main>
        <div class="project-info">
            <p><strong>Autor:</strong> <?= htmlspecialchars($project['author']) ?></p>
            <p><strong>Descrição:</strong> <?= nl2br(htmlspecialchars($project['description'])) ?></p>
            <p><strong>Criado em:</strong> <?= htmlspecialchars($project['created_at']) ?></p>
            <?php if ($project['filename_original']): ?>
                <p><strong>Arquivo:</strong> <a href="<?= htmlspecialchars($project['path']) ?>" download><?= htmlspecialchars($project['filename_original']) ?></a></p>
            <?php endif; ?>
            <p>
                <button class="btn btn-fav <?= $isFavorite ? 'active' : '' ?>" onclick="toggleFavorite(<?= $projectId ?>, this)">
                    <?= $isFavorite ? 'Desfavoritar' : 'Favoritar' ?> (<?= $favoriteCount ?>)
                </button>
                <button class="btn btn-view" onclick="generateQR('<?= htmlspecialchars("http://$_SERVER[HTTP_HOST]" . site_url('public/view_project.php?id=' . $projectId)) ?>')">Gerar QR Code</button>
                <?php if ($user['role'] === 'admin' || $project['user_id'] == $user['id']): ?>
                    <button class="btn btn-view" onclick="openModal(<?= $project['id'] ?>)">Editar</button>
                    <button class="btn btn-delete" onclick="deleteProject(<?= $project['id'] ?>)">Excluir</button>
                <?php endif; ?>
            </p>
        </div>

        <section class="materials">
            <h2>Materiais do Projeto</h2>
            <table>
                <thead>
                    <tr>
                        <th>Arquivo</th>
                        <th>Data</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $mat): ?>
                        <tr>
                            <td><?= htmlspecialchars($mat['filename_original']) ?></td>
                            <td><?= htmlspecialchars($mat['created_at']) ?></td>
                            <td>
                                <a href="<?= htmlspecialchars($mat['path']) ?>" class="btn btn-view" target="_blank">Visualizar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($materials)): ?>
                        <tr>
                            <td colspan="3">Nenhum material disponível.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="comments">
            <h2>Comentários</h2>
            <?php foreach ($comments as $c): ?>
                <div class="comment-item">
                    <strong><?= htmlspecialchars($c['nome']) ?>:</strong>
                    <p><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
                    <small><?= htmlspecialchars($c['created_at']) ?></small>
                </div>
            <?php endforeach; ?>
            <?php if (empty($comments)): ?>
                <p>Nenhum comentário disponível.</p>
            <?php endif; ?>

            <div class="comment-form">
                <textarea id="commentText" placeholder="Adicionar comentário..." required></textarea>
                <button onclick="addComment(<?= $projectId ?>)">Enviar</button>
            </div>
        </section>

        <!-- Modal para Edição de Projeto -->
        <div id="projectModal">
            <div class="modal-content">
                <h2 id="modalTitle">Editar Projeto</h2>
                <form id="projectForm" enctype="multipart/form-data">
                    <input type="hidden" id="projectId" name="id">
                    <label>Título:</label>
                    <input type="text" id="projectTitle" name="title" required>
                    <label>Descrição:</label>
                    <textarea id="projectDescription" name="description"></textarea>
                    <label>Arquivo (jpg, png, pdf, docx, zip; máx. 10MB):</label>
                    <input type="file" id="projectFile" name="file" accept=".jpg,.jpeg,.png,.pdf,.docx,.zip">
                    <p id="currentFile" style="display:none;">Arquivo atual: <span></span></p>
                    <button type="button" class="btn btn-save" onclick="saveProject()">Salvar</button>
                    <button type="button" class="btn btn-cancel" onclick="closeModal()">Cancelar</button>
                </form>
            </div>
        </div>
    </main>
    <script>
        const API_TOGGLE_FAVORITE = "<?= site_url('public/toggle_favorite.php') ?>";
        const API_ADD_COMMENT = "<?= site_url('public/add_comment.php') ?>";
        const API_VIEW_PROJECT = "<?= site_url('public/view_project.php') ?>";
        const API_SAVE_PROJECT = "<?= site_url('public/save_project.php') ?>";
        const API_DELETE_PROJECT = "<?= site_url('public/delete_project.php') ?>";
        const MANAGE_PROJECTS_PAGE = "<?= site_url('public/manage_projects.php') ?>";
    </script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
    <script src="<?= site_url('public/assets/js/student_view_project.js') ?>"></script>
</body>

</html>