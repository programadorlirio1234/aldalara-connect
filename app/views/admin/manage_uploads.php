<?php
// app/Views/admin/manage_uploads.php
require_once __DIR__ . '/../../../lib/auth.php';
require_once __DIR__ . '/../../../lib/db.php';

Auth::initSession();
if (!Auth::check()) {
    header('Location: ../../../public/login.php');
    exit;
}

$user = Auth::user();

// Verificar role
if (!in_array($user['role'], ['admin', 'professor'])) {
    echo "Acesso negado!";
    exit;
}

// Buscar projetos disponíveis para o usuário
if ($user['role'] === 'admin') {
    $projects = DB::fetchAll("SELECT id, title FROM projects ORDER BY created_at DESC");
} else {
    $projects = DB::fetchAll("SELECT id, title FROM projects WHERE user_id=? ORDER BY created_at DESC", [$user['id']]);
}

// Processar upload via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $project_id = $_POST['project_id'] ?? '';
    $file = $_FILES['file'];
    $filename = time() . '_' . basename($file['name']);
    $target = __DIR__ . '/../../../public/uploads/' . $filename;

    if (!in_array(strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)), ['pdf', 'docx', 'pptx', 'jpg', 'png'])) {
        $error = "Formato de arquivo não permitido.";
    } elseif ($file['size'] > 10 * 1024 * 1024) { // 10MB limite
        $error = "Arquivo muito grande. Máx 10MB.";
    } elseif (!move_uploaded_file($file['tmp_name'], $target)) {
        $error = "Erro ao salvar arquivo.";
    } else {
        DB::insert('uploads', [
            'filename' => $filename,
            'filename_original' => $file['name'],
            'user_id' => $user['id'],
            'project_id' => $project_id,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $success = "Arquivo enviado com sucesso!";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Uploads - AldaLara Connect</title>
    <link rel="stylesheet" href="../../../public/assets/css/main.css">
    <link rel="stylesheet" href="../../../public/assets/css/manage_uploads.css">
</head>
<body>
    <header>
        <h1>Gerenciar Uploads</h1>
        <div>
            Olá, <?= htmlspecialchars($user['name']) ?> |
            <a href="../../../app/Views/admin/dashboard.php">Dashboard</a> |
            <form method="POST" action="../../../public/logout.php" style="display:inline;"><button type="submit" class="logout-btn">Logout</button></form>
        </div>
    </header>

    <div class="container">
        <h2>Enviar material para projeto</h2>
        <?php if (!empty($error)): ?>
            <div class='msg error'><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class='msg success'><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label for="project_id">Selecione o projeto:</label>
            <select name="project_id" required>
                <option value="">-- Selecione --</option>
                <?php foreach($projects as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['title']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="file">Escolha o arquivo:</label>
            <input type="file" name="file" required>

            <button type="submit">Enviar</button>
        </form>

        <h2>Uploads recentes</h2>
        <table>
            <thead>
                <tr>
                    <th>Projeto</th>
                    <th>Arquivo</th>
                    <th>Enviado em</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $uploads = DB::fetchAll("SELECT u.*, p.title AS project_title FROM uploads u LEFT JOIN projects p ON u.project_id = p.id ORDER BY u.created_at DESC LIMIT 10");
                foreach($uploads as $up): ?>
                    <tr>
                        <td><?= htmlspecialchars($up['project_title']) ?></td>
                        <td><?= htmlspecialchars($up['filename_original']) ?></td>
                        <td><?= htmlspecialchars($up['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>