<?php
// public/teacher_classes.php

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/db.php';


Auth::initSession();

// Apenas professores
if (!Auth::check() || !Auth::isRole('professor')) {
    header('Location: login.php');
    exit;
}

$user = Auth::user();
$csrf_token = Auth::csrfToken();

// Pegar ID da turma via GET
$class_id = intval($_GET['class_id'] ?? 0);
if (!$class_id) {
    header('Location: teacher_dashboard.php');
    exit;
}

// Verificar se turma pertence ao professor
$class = DB::fetch("SELECT id, name FROM classes WHERE id = ? AND teacher_id = ?", [$class_id, $user['id']]);
if (!$class) {
    header('Location: teacher_dashboard.php');
    exit;
}

// Carregar alunos para o dropdown do modal
$students = DB::fetchAll("
    SELECT u.id, u.name
    FROM users u
    JOIN class_students cs ON u.id = cs.student_id
    WHERE cs.class_id = ? AND u.role = 'student'
    ORDER BY u.name
", [$class_id]);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Turma: <?= htmlspecialchars($class['name']) ?> - AldaLara Connect</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        :root {
            --primary-color: #0d47a1;
            --secondary-color: #1976d2;
            --accent-color: #fbc02d;
            --danger-color: #e53935;
            --text-color: #333;
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: #fff;
            min-height: 100vh;
        }

        header {
            background: rgba(13, 71, 161, 0.85);
            backdrop-filter: blur(8px);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            margin: 0;
            font-size: 24px;
        }

        nav a {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: bold;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        nav a:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        .container {
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            color: var(--text-color);
        }

        h2 {
            color: var(--primary-color);
            font-size: 22px;
            margin-bottom: 20px;
        }

        .add-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            background: var(--primary-color);
            color: #fff;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .add-btn:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ccc;
        }

        th {
            background: var(--primary-color);
            color: #fff;
            font-weight: bold;
        }

        .edit-btn, .delete-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 5px;
            color: #fff;
            transition: all 0.3s ease;
        }

        .edit-btn {
            background: var(--accent-color);
        }

        .edit-btn:hover {
            background: #e6b800;
        }

        .delete-btn {
            background: var(--danger-color);
        }

        .delete-btn:hover {
            background: #d32f2f;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 400px;
            max-width: 90%;
            color: var(--text-color);
        }

        .close {
            float: right;
            cursor: pointer;
            font-weight: bold;
            font-size: 18px;
            color: var(--danger-color);
        }

        .modal-content h3 {
            margin-top: 0;
            color: var(--primary-color);
        }

        .modal-content select,
        .modal-content input {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        .modal-content button[type="submit"] {
            padding: 10px;
            border: none;
            border-radius: 6px;
            background: var(--primary-color);
            color: #fff;
            font-weight: bold;
            cursor: pointer;
        }

        .modal-content button[type="submit"]:hover {
            background: var(--secondary-color);
        }

        .no-data {
            text-align: center;
            padding: 20px;
        }

        .loader {
            display: none;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--primary-color);
            border-radius: 50%;
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .container {
                margin: 10px;
                padding: 15px;
            }

            header {
                padding: 15px;
                flex-direction: column;
                gap: 10px;
            }

            h2 {
                font-size: 18px;
            }

            th, td {
                font-size: 14px;
                padding: 10px;
            }

            .add-btn, .edit-btn, .delete-btn {
                padding: 8px 12px;
                font-size: 14px;
            }

            .modal-content {
                width: 90%;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>Turma: <?= htmlspecialchars($class['name']) ?> - AldaLara Connect</h1>
        <nav>
            <a href="teacher_dashboard.php">Voltar ao Painel</a>
            <a href="logout.php">Sair</a>
        </nav>
    </header>

    <div class="container">
        <h2>Alunos e Notas</h2>
        <button class="add-btn" onclick="openModal()">Adicionar Nota</button>
        <div class="loader" id="loader"></div>
        <table id="studentsTable">
            <thead>
                <tr>
                    <th>Aluno</th>
                    <th>Email</th>
                    <th>Nota</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <!-- Conteúdo via JS -->
            </tbody>
        </table>
    </div>

    <!-- Modal para adicionar/editar notas -->
    <div class="modal" id="gradeModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 id="modalTitle">Adicionar Nota</h3>
            <form id="gradeForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <select name="student_id" id="student_id" required>
                    <option value="">Selecione um aluno</option>
                    <?php foreach ($students as $student): ?>
                        <option value="<?= $student['id'] ?>"><?= htmlspecialchars($student['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="grade" id="grade" placeholder="Nota (0-100)" min="0" max="100" step="0.1" required>
                <button type="submit">Salvar</button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script>
        // Animar entrada do container
        gsap.from('.container', { opacity: 0, y: -20, duration: 1, ease: 'power2.out' });

        const csrfToken = "<?= htmlspecialchars($csrf_token) ?>";
        const classId = <?= $class_id ?>;
        const studentsTable = document.querySelector('#studentsTable tbody');
        const modal = document.getElementById('gradeModal');
        const gradeForm = document.getElementById('gradeForm');
        const studentInput = document.getElementById('student_id');
        const gradeInput = document.getElementById('grade');
        const modalTitle = document.getElementById('modalTitle');
        const loader = document.getElementById('loader');

        let editingGradeId = null;

        // Carregar alunos e notas
        async function loadStudents() {
            loader.style.display = 'block';
            try {
                const response = await axios.get(`../api/teacher.php?action=list_students&class_id=${classId}`, {
                    headers: { 'X-CSRF-TOKEN': csrfToken }
                });
                studentsTable.innerHTML = '';
                if (response.data.success && response.data.students?.length) {
                    response.data.students.forEach((st, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>${st.name}</td>
                            <td>${st.email}</td>
                            <td>${st.grade !== null ? st.grade : '-'}</td>
                            <td>
                                <button class="edit-btn" onclick="editGrade(${st.id}, ${st.grade !== null ? st.grade : 'null'})">Editar</button>
                                <button class="delete-btn" onclick="deleteGrade(${st.id})" ${st.grade === null ? 'disabled' : ''}>Excluir</button>
                            </td>
                        `;
                        studentsTable.appendChild(tr);
                        gsap.from(tr, { opacity: 0, y: 10, duration: 0.5, ease: 'power1.out', delay: 0.1 * index });
                    });
                } else {
                    studentsTable.innerHTML = '<tr><td colspan="4" class="no-data">Nenhum aluno encontrado</td></tr>';
                }
            } catch (err) {
                studentsTable.innerHTML = '<tr><td colspan="4" class="no-data">Erro ao carregar alunos</td></tr>';
                console.error('Erro:', err.response?.data?.error || err.message);
            } finally {
                loader.style.display = 'none';
            }
        }

        // Abrir modal para adicionar nota
        function openModal() {
            editingGradeId = null;
            studentInput.value = '';
            gradeInput.value = '';
            modalTitle.innerText = 'Adicionar Nota';
            studentInput.disabled = false;
            modal.style.display = 'flex';
            gsap.from('.modal-content', { opacity: 0, scale: 0.8, duration: 0.3, ease: 'power2.out' });
        }

        // Abrir modal para editar nota
        function editGrade(studentId, grade) {
            editingGradeId = studentId;
            studentInput.value = studentId;
            gradeInput.value = grade !== null ? grade : '';
            modalTitle.innerText = 'Editar Nota';
            studentInput.disabled = true; // Impede mudar aluno ao editar
            modal.style.display = 'flex';
            gsap.from('.modal-content', { opacity: 0, scale: 0.8, duration: 0.3, ease: 'power2.out' });
        }

        // Fechar modal
        function closeModal() {
            modal.style.display = 'none';
        }

        // Salvar nota (adicionar/editar)
        gradeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const studentId = studentInput.value;
            const grade = parseFloat(gradeInput.value);
            const formCsrfToken = gradeForm.querySelector('[name="csrf_token"]').value;

            if (!studentId || isNaN(grade) || grade < 0 || grade > 100) {
                alert('Selecione um aluno e insira uma nota válida (0-100).');
                return;
            }

            try {
                const action = editingGradeId ? 'update_grade' : 'add_grade';
                const response = await axios.post(`../api/teacher.php?action=${action}`, {
                    class_id: classId,
                    student_id: studentId,
                    grade: grade,
                    csrf_token: formCsrfToken
                }, {
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                });

                if (response.data.success) {
                    closeModal();
                    loadStudents();
                    alert(response.data.message || 'Nota salva com sucesso!');
                } else {
                    alert(response.data.error || 'Erro ao salvar nota.');
                }
            } catch (err) {
                console.error('Erro:', err.response?.data?.error || err.message);
                alert('Erro na requisição.');
            }
        });

        // Excluir nota
        async function deleteGrade(studentId) {
            if (!confirm('Deseja realmente excluir a nota deste aluno?')) return;

            try {
                const response = await axios.post(`../api/teacher.php?action=delete_grade`, {
                    class_id: classId,
                    student_id: studentId,
                    csrf_token: csrfToken
                }, {
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                });

                if (response.data.success) {
                    loadStudents();
                    alert(response.data.message || 'Nota excluída com sucesso!');
                } else {
                    alert(response.data.error || 'Erro ao excluir nota.');
                }
            } catch (err) {
                console.error('Erro:', err.response?.data?.error || err.message);
                alert('Erro na requisição.');
            }
        }

        // Fechar modal clicando fora
        window.onclick = function(event) {
            if (event.target === modal) {
                closeModal();
            }
        };

        // Inicializar
        loadStudents();
    </script>
</body>
</html>