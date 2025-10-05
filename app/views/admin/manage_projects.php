<?php
// app/Views/admin/manage_projects.php
require_once __DIR__ . '/../../../lib/auth.php';
require_once __DIR__ . '/../../../lib/db.php';

Auth::initSession();
if (!Auth::check()) {
    header('Location: ../../../public/login.php');
    exit;
}

$user = Auth::user();

// Buscar todos os projetos do usuário (ou todos se for administrador)
if ($user['role'] === 'admin') {
    $projects = DB::fetchAll("
        SELECT p.id, p.title, p.description, p.created_at, u.name as author, up.filename_original, up.path 
        FROM projects p 
        LEFT JOIN users u ON p.user_id = u.id 
        LEFT JOIN uploads up ON p.upload_id = up.id 
        ORDER BY p.created_at DESC
    ");
} else {
    $projects = DB::fetchAll("
        SELECT p.id, p.title, p.description, p.created_at, up.filename_original, up.path 
        FROM projects p 
        LEFT JOIN uploads up ON p.upload_id = up.id 
        WHERE p.user_id = ? 
        ORDER BY p.created_at DESC
    ", [$user['id']]);
}

// Estatísticas rápidas
$totalProjects = DB::fetchColumn("SELECT COUNT(*) FROM projects WHERE user_id = ?", [$user['id']]);
$totalUploads = DB::fetchColumn("SELECT COUNT(*) FROM uploads WHERE user_id = ?", [$user['id']]);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Projetos - AldaLara Connect</title>
    <link rel="stylesheet" href="../../../public/assets/css/main.css">
</head>
<body>
    <header>
        <h1>Gerenciar Projetos</h1>
        <div class="user-info">
            Olá, <?= htmlspecialchars($user['name']) ?> |
            <form method="POST" action="../../../public/logout.php" style="display:inline;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </header>

    <div class="container">
        <div class="stats">
            <div class="card">
                <h2><?= $totalProjects ?></h2>
                <p>Projetos enviados</p>
            </div>
            <div class="card">
                <h2><?= $totalUploads ?></h2>
                <p>Materiais enviados</p>
            </div>
        </div>

        <button class="btn btn-add" onclick="openModal('addProjectModal')">Adicionar Novo Projeto</button>

        <table>
            <thead>
                <tr>
                    <th>Título</th>
                    <?php if($user['role'] === 'admin') echo '<th>Autor</th>'; ?>
                    <th>Data</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($projects as $proj): ?>
                    <tr>
                        <td><?= htmlspecialchars($proj['title']) ?></td>
                        <?php if($user['role'] === 'admin') echo '<td>'.htmlspecialchars($proj['author']).'</td>'; ?>
                        <td><?= htmlspecialchars($proj['created_at']) ?></td>
                        <td>
                            <button class="btn btn-edit" onclick="editProject(<?= $proj['id'] ?>, '<?= htmlspecialchars(addslashes($proj['title'])) ?>', '<?= htmlspecialchars(addslashes($proj['description'])) ?>')">Editar</button>
                            <button class="btn btn-delete" onclick="deleteProject(<?= $proj['id'] ?>)">Excluir</button>
                            <button class="btn btn-view" onclick="window.open('../../../app/Views/student/view_project.php?id=<?= $proj['id'] ?>','_blank')">Visualizar</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal adicionar/editar projeto -->
    <form id="addProjectModal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle">Adicionar Projeto</h3>
            <input type="hidden" id="projectId" value="">
            <input type="text" id="projectTitle" placeholder="Título do projeto" required>
            <textarea id="projectDesc" placeholder="Descrição do projeto" rows="4"></textarea>
            <input type="file" id="projectFile">
            <button type="button" onclick="saveProject()">Salvar</button>
            <button type="button" class="close-modal" onclick="closeModal('addProjectModal')">Fechar</button>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
    <script src="../../../public/assets/js/manage_projects.js"></script>
</body>
</html>