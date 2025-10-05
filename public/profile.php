<?php
// public/profile.php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';

    Auth::initSession();
    if (!Auth::check()) {
        header('Location: login.php');
        exit;
    }

    $user = Auth::user();

// Pontuação total do usuário
$totalPoints = DB::fetchColumn("
    SELECT
        COALESCE(SUM(CASE WHEN m.id IS NOT NULL THEN 10 ELSE 0 END),0) +
        COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN 20 ELSE 0 END),0) AS points
    FROM users u
    LEFT JOIN uploads m ON u.id = m.user_id
    LEFT JOIN projects p ON u.id = p.user_id
    WHERE u.id = ?
", [$user['id']]);

// Projetos do usuário
$userProjects = DB::fetchAll("
    SELECT p.*, u.filename_original, u.path 
    FROM projects p 
    LEFT JOIN uploads u ON p.upload_id = u.id 
    WHERE p.user_id = ? 
    ORDER BY p.created_at DESC
", [$user['id']]);

// Uploads do usuário
$userUploads = DB::fetchAll("SELECT * FROM uploads WHERE user_id = ? ORDER BY created_at DESC", [$user['id']]);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Perfil - <?= htmlspecialchars($user['name']) ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: linear-gradient(145deg,#0d47a1,#1976d2); 
            color:#fff; 
            margin:0; 
        }
        header {
            padding:20px 40px;
            background: rgba(13,71,161,0.85);
            display:flex;
            justify-content:space-between;
            align-items:center;
            backdrop-filter:blur(8px);
        }
        header h1 { margin:0; font-size:24px; font-weight:700; }
        .logout-btn { background:#e53935; border:none; padding:8px 16px; border-radius:8px; cursor:pointer; font-weight:bold; color:#fff; transition:all 0.3s ease; }
        .logout-btn:hover { background:#d32f2f; transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.3); }
        main { padding:30px 40px; }
        .section { background: rgba(255,255,255,0.1); padding:20px; border-radius:16px; margin-bottom:30px; backdrop-filter:blur(6px); }
        .section h2 { margin-top:0; color:#fff; }
        table { width:100%; border-collapse: collapse; margin-top:15px; }
        th, td { padding:10px; border-radius:8px; text-align:left; backdrop-filter:blur(4px); background:rgba(255,255,255,0.05); color:#fff; font-size:14px; }
        th { background:rgba(255,255,255,0.2); }
        tr:hover { background:rgba(255,255,255,0.15); }
        .btn { padding:5px 10px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; color:#fff; transition:all 0.3s; }
        .btn-edit { background:#43a047; }
        .btn-edit:hover { background:#388e3c; transform:translateY(-2px); }
        .btn-delete { background:#e53935; }
        .btn-delete:hover { background:#d32f2f; transform:translateY(-2px); }
        .btn-qr { background:#fbc02d; color:#000; }
        .btn-qr:hover { background:#f9a825; transform:translateY(-2px); }
        .btn-view { background: #2196f3; }
        .btn-view:hover { background: #1976d2; transform:translateY(-2px); }
        .points { font-size:28px; font-weight:bold; margin:10px 0; color:#ffeb3b; }
        #projectModal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        #projectModal .modal-content {
            background: #fff;
            color: #000;
            padding: 20px;
            border-radius: 8px;
            width: 400px;
            max-width: 90%;
        }
        #projectModal form {
            display: flex;
            flex-direction: column;
        }
        #projectModal input,
        #projectModal textarea {
            margin-bottom: 10px;
            padding: 8px;
        }
        #projectModal button {
            padding: 8px;
            margin-right: 10px;
        }
        a {
            color: #fff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<header>
    <h1>Perfil de <?= htmlspecialchars($user['name']) ?></h1>
    <div class="user-info">
        <a href="dashboard.php">Dashboard</a> |
        <form method="POST" action="logout.php" style="display:inline;">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </div>
</header>

<main>
    <div class="section">
        <h2>Informações do Usuário</h2>
        <p><strong>Nome:</strong> <?= htmlspecialchars($user['name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        <p class="points">Pontuação Total: <?= $totalPoints ?></p>
    </div>

    <div class="section">
        <h2>Meus Projetos</h2>
        <button class="btn btn-edit" onclick="openModal()">Novo Projeto</button>
        <table>
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Descrição</th>
                    <th>Arquivo</th>
                    <th>Data</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userProjects as $proj): ?>
                    <tr>
                        <td><?= htmlspecialchars($proj['title']) ?></td>
                        <td><?= htmlspecialchars($proj['description']) ?></td>
                        <?php if ($proj['filename_original']): ?>
                            <td><a href="<?= htmlspecialchars($proj['path']) ?>" download><?= htmlspecialchars($proj['filename_original']) ?></a></td>
                        <?php else: ?>
                            <td>Nenhum arquivo</td>
                        <?php endif; ?>
                        <td><?= htmlspecialchars($proj['created_at']) ?></td>
                        <td>
                            <button class="btn btn-view" onclick="window.open('view_project.php?id=<?= $proj['id'] ?>','_blank')">Visualizar</button>
                            <button class="btn btn-edit" onclick="openModal(<?= $proj['id'] ?>)">Editar</button>
                            <button class="btn btn-delete" onclick="deleteProject(<?= $proj['id'] ?>)">Excluir</button>
                            <?php if($proj['filename_original']): ?>
                                <button class="btn btn-qr" onclick="generateQR('<?= $proj['id'] ?>')">QR</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Meus Uploads</h2>
        <table>
            <thead>
                <tr>
                    <th>Arquivo</th>
                    <th>Data</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userUploads as $up): ?>
                    <tr>
                        <td><?= htmlspecialchars($up['filename_original']) ?></td>
                        <td><?= htmlspecialchars($up['created_at']) ?></td>
                        <td>
                            <button class="btn btn-view" onclick="window.open('uploads/<?= urlencode($up['filename_original']) ?>','_blank')">Visualizar</button>
                            <button class="btn btn-qr" onclick="generateQR('<?= $up['filename_original'] ?>')">QR</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Modal para Criação/Edição de Projeto -->
<div id="projectModal">
    <div class="modal-content">
        <h2 id="modalTitle">Novo Projeto</h2>
        <form id="projectForm">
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

<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
<script>
    function generateQR(data) {
        let qrWindow = window.open("", "_blank", "width=300,height=300");
        QRCode.toDataURL(data).then(url => {
            qrWindow.document.write("<img src='" + url + "' style='width:100%;'>");
        });
    }

    function deleteProject(id) {
        if(confirm("Tem certeza que deseja excluir este projeto?")) {
            fetch('delete_project.php', {
                method:'POST',
                headers: {'Content-Type':'application/x-www-form-urlencoded'},
                body: 'id='+id
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'ok') {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Erro ao excluir projeto: ' + data.message);
                }
            })
            .catch(error => alert('Erro: ' + error));
        }
    }

    function openModal(id = null) {
        document.getElementById('modalTitle').textContent = id ? 'Editar Projeto' : 'Novo Projeto';
        document.getElementById('projectId').value = id || '';
        document.getElementById('projectTitle').value = '';
        document.getElementById('projectDescription').value = '';
        document.getElementById('projectFile').value = '';
        document.getElementById('currentFile').style.display = 'none';

        if (id) {
            fetch(`view_project.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'error') {
                        alert(data.message);
                        return;
                    }
                    document.getElementById('projectTitle').value = data.title;
                    document.getElementById('projectDescription').value = data.description;
                    if (data.filename_original) {
                        document.getElementById('currentFile').style.display = 'block';
                        document.getElementById('currentFile').querySelector('span').textContent = data.filename_original;
                    }
                })
                .catch(error => alert('Erro ao carregar dados do projeto: ' + error));
        }

        document.getElementById('projectModal').style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('projectModal').style.display = 'none';
    }

    function saveProject() {
        const form = document.getElementById('projectForm');
        const formData = new FormData(form);

        fetch('save_project.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'ok') {
                alert(data.message);
                closeModal();
                location.reload();
            } else {
                alert('Erro ao salvar projeto: ' + data.message);
            }
        })
        .catch(error => alert('Erro: ' + error));
    }
</script>
</body>
</html>