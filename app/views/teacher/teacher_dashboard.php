<?php
// app/Views/teacher/teacher_dashboard.php
require_once __DIR__ . '/../../../config.php'; // Include config.php first with direct path
require_once base_path('lib/auth.php');
require_once base_path('lib/db.php');

Auth::initSession();

// Apenas professores (role = teacher)
if (!Auth::check() || !Auth::isRole('teacher')) {
    header('Location: ' . site_url('public/login.php'));
    exit;
}

$user = Auth::user();
$csrf_token = Auth::csrfToken();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard do Professor - AldaLara Connect</title>
    <link rel="stylesheet" href="<?= site_url('public/assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= site_url('public/assets/css/teacher_dashboard.css') ?>">
</head>

<body>
    <header>
        <h1>Dashboard do Professor - AldaLara Connect</h1>
        <div class="user-info">
            <span>Bem-vindo, <?= htmlspecialchars($user['nome']) ?> 👨‍🏫</span>
            <a href="<?= site_url('app/Views/teacher/teacher_classes.php') ?>">Turmas</a>
            <a href="<?= site_url('public/profile.php') ?>">Perfil</a>
            <a href="<?= site_url('public/logout.php') ?>">Sair</a>
        </div>
    </header>
    <div class="container">
        <h2>Minhas Turmas</h2>
        <div class="loader" id="loader"></div>
        <table id="classesTable">
            <thead>
                <tr>
                    <th>Nome da Turma</th>
                    <th>Quantidade de Alunos</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="3" class="no-data">Carregando turmas...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script>
        const API_CLASSES = "<?= site_url('app/api/teacher.php?action=list_classes') ?>";
        const PAGE_CLASS_VIEW = "<?= site_url('app/Views/teacher/teacher_classes.php') ?>";
        const CSRF_TOKEN = "<?= htmlspecialchars($csrf_token) ?>";
    </script>
    <script src="<?= site_url('public/assets/js/teacher_dashboard.js') ?>"></script>
</body>

</html>