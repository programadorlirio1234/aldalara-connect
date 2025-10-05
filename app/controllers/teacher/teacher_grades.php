<?php
// public/teacher_grades.php

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui auth.php usando BASE_DIR
require_once BASE_DIR . 'lib/auth.php';

Auth::initSession();

// Verifica se é professor
if (!Auth::check() || !Auth::isRole('professor')) {
    header('Location: login.php');
    exit;
}

$user = Auth::user();
$csrf_token = Auth::csrfToken();

// Verifica se foi passado class_id
$class_id = intval($_GET['class_id'] ?? 0);
if ($class_id <= 0) {
    die("ID da turma inválido.");
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gerenciar Notas - AldaLara Connect</title>
<link rel="stylesheet" href="assets/css/main.css">
<style>
body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f5f5f5; margin:0; }
header { background: #0d47a1; color:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; }
nav a { color:white; margin-left:15px; text-decoration:none; font-weight:bold; }
.container { padding:20px 30px; }
table { width:100%; border-collapse: collapse; margin-top:20px; }
th, td { border:1px solid #ddd; padding:10px; text-align:left; }
th { background:#1976d2; color:white; }
button { padding:5px 10px; border:none; border-radius:5px; cursor:pointer; }
button.edit { background:#fbc02d; color:#000; }
button.delete { background:#e53935; color:white; }
button.save { background:#0d47a1; color:white; }
.loader { display:none; margin:20px auto; border:4px solid #f3f3f3; border-top:4px solid #0d47a1; border-radius:50%; width:30px; height:30px; animation: spin 1s linear infinite; }
@keyframes spin { 0%{ transform: rotate(0deg); } 100%{ transform: rotate(360deg); } }
</style>
</head>
<body>

<header>
    <div>Olá, <?= htmlspecialchars($user['name']) ?> 👨‍🏫</div>
    <nav>
        <a href="teacher_classes.php">Minhas Turmas</a>
        <a href="logout.php">Sair</a>
    </nav>
</header>

<div class="container">
    <h2>Gerenciar Notas da Turma #<?= $class_id ?></h2>
    <div class="loader" id="loader"></div>
    <table id="gradesTable">
        <thead>
            <tr>
                <th>Aluno</th>
                <th>Nota</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script>
const classId = <?= $class_id ?>;
const csrfToken = "<?= $csrf_token ?>";
const loader = document.getElementById('loader');
const gradesTableBody = document.querySelector('#gradesTable tbody');

async function fetchGrades() {
    loader.style.display = 'block';
    gradesTableBody.innerHTML = '';
    try {
        const res = await axios.get(`../api/teacher.php?action=list_grades&class_id=${classId}`, {
            headers: {'X-CSRF-TOKEN': csrfToken}
        });
        loader.style.display = 'none';
        if (res.data.success) {
            res.data.grades.forEach(student => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${student.name}</td>
                    <td><input type="number" min="0" max="100" value="${student.grade ?? ''}" data-student-id="${student.id}" /></td>
                    <td>
                        <button class="save" onclick="saveGrade(${student.id}, this)">💾 Salvar</button>
                        <button class="delete" onclick="deleteGrade(${student.id}, this)">❌ Deletar</button>
                    </td>
                `;
                gradesTableBody.appendChild(tr);
            });
        } else {
            gradesTableBody.innerHTML = `<tr><td colspan="3">${res.data.error || 'Nenhuma nota encontrada.'}</td></tr>`;
        }
    } catch (err) {
        loader.style.display = 'none';
        gradesTableBody.innerHTML = '<tr><td colspan="3">Erro ao carregar notas.</td></tr>';
        console.error(err);
    }
}

async function saveGrade(studentId, btn) {
    const input = btn.closest('tr').querySelector('input');
    const grade = parseFloat(input.value);
    if (isNaN(grade) || grade < 0 || grade > 100) {
        alert('Insira uma nota válida entre 0 e 100.');
        return;
    }

    try {
        const res = await axios.post(`../api/teacher.php?action=save_grade`, {
            student_id: studentId,
            class_id: classId,
            grade: grade,
            csrf_token: csrfToken
        }, { headers:{ 'Content-Type':'application/json' } });

        if (res.data.success) {
            alert('Nota salva com sucesso!');
        } else {
            alert(res.data.error || 'Falha ao salvar nota.');
        }
    } catch (err) {
        console.error(err);
        alert('Erro ao salvar nota.');
    }
}

async function deleteGrade(studentId, btn) {
    if (!confirm('Tem certeza que deseja deletar esta nota?')) return;

    try {
        const res = await axios.post(`../api/teacher.php?action=delete_grade`, {
            student_id: studentId,
            class_id: classId,
            csrf_token: csrfToken
        }, { headers:{ 'Content-Type':'application/json' } });

        if (res.data.success) {
            btn.closest('tr').remove();
            alert('Nota deletada com sucesso!');
        } else {
            alert(res.data.error || 'Falha ao deletar nota.');
        }
    } catch (err) {
        console.error(err);
        alert('Erro ao deletar nota.');
    }
}

fetchGrades();
</script>

</body>
</html>
