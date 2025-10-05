<?php
/**
 * migrations/seed_teacher.php
 * Cria um utilizador com role = 'teacher' de forma segura.
 *
 * Uso: aceda via browser (após importar o schema.sql)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/db.php';

$pdo = get_db_connection();

// Verifica se já existe professor com role 'teacher' (opcional)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'teacher'");
$stmt->execute();
$exists = $stmt->fetchColumn();

if ($exists > 0) {
    echo "<p style='color:green;font-family:monospace'>Já existe pelo menos um utilizador com role 'teacher'.</p>";
    echo "<p><a href='../public/login.php'>Ir para login</a></p>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? 'Teacher');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo "<p style='color:red'>⚠️ Email e password são obrigatórios!</p>";
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password_hash, role, created_at)
            VALUES (:name, :email, :password_hash, 'teacher', NOW())
        ");
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password_hash' => $hash
        ]);

        echo "<p style='color:green;font-family:monospace'>✅ Teacher criado com sucesso!</p>";
        echo "<p><b>Email:</b> " . htmlspecialchars($email) . "</p>";
        echo "<p><b>Password:</b> (a que inseriste)</p>";
        echo "<p><a href='../public/login.php'>Ir para login</a></p>";
        exit;
    }
}
?>

<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Seed Teacher - AldaLara Connect</title>
    <style>
        body {
            font-family: Arial, monospace;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            background: #f6f8fb
        }
        .box {
            background: #fff;
            padding: 24px;
            border-radius: 10px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            width: 360px
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 6px
        }
        button {
            width: 100%;
            padding: 10px;
            background: #1976d2;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer
        }
    </style>
</head>
<body>
    <div class="box">
        <h2>Criar Teacher</h2>
        <form method="post">
            <label>Nome</label>
            <input type="text" name="name" value="Teacher">
            <label>Email</label>
            <input type="email" name="email" placeholder="teacher@instituto.local" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <button type="submit">Criar Teacher</button>
        </form>
    </div>
</body>
</html>
