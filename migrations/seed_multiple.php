<?php
/**
 * migrations/seed_multiple.php
 * Seed de teste com formulário: cria admin, teacher e vários students.
 *
 * Uso: aceda via browser -> preencher formulário -> enviar
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/db.php';

$pdo = get_db_connection();

function createUser($pdo, $name, $email, $password, $role) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetchColumn() > 0) {
        return "<li style='color:orange'>⚠️ Já existe: {$email} ({$role})</li>";
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password_hash, role, created_at)
        VALUES (:name, :email, :password_hash, :role, NOW())
    ");
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':password_hash' => $hash,
        ':role' => $role
    ]);

    return "<li style='color:green'>✅ Criado: {$email} ({$role}) | Password: {$password}</li>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2>🔹 Resultado do Seed</h2>";
    echo "<ul style='font-family:monospace'>";

    // Admin
    if (!empty($_POST['admin_email']) && !empty($_POST['admin_password'])) {
        echo createUser(
            $pdo,
            $_POST['admin_name'] ?? 'Administrador',
            $_POST['admin_email'],
            $_POST['admin_password'],
            'admin'
        );
    }

    // Teacher
    if (!empty($_POST['teacher_email']) && !empty($_POST['teacher_password'])) {
        echo createUser(
            $pdo,
            $_POST['teacher_name'] ?? 'Teacher',
            $_POST['teacher_email'],
            $_POST['teacher_password'],
            'teacher'
        );
    }

    // Students (loop dinâmico)
    if (!empty($_POST['students']) && is_array($_POST['students'])) {
        foreach ($_POST['students'] as $student) {
            if (!empty($student['email']) && !empty($student['password'])) {
                echo createUser(
                    $pdo,
                    $student['name'] ?? 'Aluno',
                    $student['email'],
                    $student['password'],
                    'student'
                );
            }
        }
    }

    echo "</ul>";
    echo "<p><a href='../public/login.php'>Ir para login</a></p>";
    echo "<p><a href='seed_multiple.php'>Voltar</a></p>";
    exit;
}
?>

<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Seed Multiple - AldaLara Connect</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f6f8fb;
            display: flex;
            justify-content: center;
            padding: 30px;
        }
        .container {
            background: #fff;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            max-width: 700px;
            width: 100%;
        }
        h2 {
            color: #1976d2;
            border-bottom: 2px solid #eee;
            padding-bottom: 8px;
        }
        .section {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        label { display:block; margin:8px 0 4px; font-weight:bold; }
        input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        .student-block { background:#fafafa; padding:10px; border-radius:6px; margin-bottom:10px; }
        button {
            margin-top: 15px;
            padding: 12px 20px;
            background: #1976d2;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover { background:#0d47a1; }
    </style>
</head>
<body>
<div class="container">
    <h2>Seed Múltiplo de Utilizadores</h2>
    <form method="post">

        <div class="section">
            <h3>👑 Administrador</h3>
            <label>Nome</label>
            <input type="text" name="admin_name" value="Administrador">
            <label>Email</label>
            <input type="email" name="admin_email" value="admin@aldalara.local" required>
            <label>Password</label>
            <input type="password" name="admin_password" value="Admin123!" required>
        </div>

        <div class="section">
            <h3>📘 Teacher</h3>
            <label>Nome</label>
            <input type="text" name="teacher_name" value="Teacher Exemplo">
            <label>Email</label>
            <input type="email" name="teacher_email" value="teacher@aldalara.local" required>
            <label>Password</label>
            <input type="password" name="teacher_password" value="Teacher123!" required>
        </div>

        <div class="section">
            <h3>🎓 Students</h3>
            <div class="student-block">
                <label>Nome</label>
                <input type="text" name="students[0][name]" value="Aluno Teste 1">
                <label>Email</label>
                <input type="email" name="students[0][email]" value="aluno1@aldalara.local" required>
                <label>Password</label>
                <input type="password" name="students[0][password]" value="Aluno123!" required>
            </div>
            <div class="student-block">
                <label>Nome</label>
                <input type="text" name="students[1][name]" value="Aluno Teste 2">
                <label>Email</label>
                <input type="email" name="students[1][email]" value="aluno2@aldalara.local" required>
                <label>Password</label>
                <input type="password" name="students[1][password]" value="Aluno123!" required>
            </div>
            <div class="student-block">
                <label>Nome</label>
                <input type="text" name="students[2][name]" value="Aluno Teste 3">
                <label>Email</label>
                <input type="email" name="students[2][email]" value="aluno3@aldalara.local" required>
                <label>Password</label>
                <input type="password" name="students[2][password]" value="Aluno123!" required>
            </div>
        </div>

        <button type="submit">Criar Utilizadores</button>
    </form>
</div>
</body>
</html>
