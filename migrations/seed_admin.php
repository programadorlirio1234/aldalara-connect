<?php
/**
 * AldaLara Connect 2.0
 * Script de inicialização para criar um utilizador administrador.
 *
 * Como usar:
 * 1. Importa primeiro o schema.sql
 * 2. Acede no browser a: http://localhost/alda_lara_connect/migrations/seed_admin.php
 * 3. Insere email e password -> será criado um admin
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/db.php';

$pdo = get_db_connection();

// Se já existe admin, avisa
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$stmt->execute();
$exists = $stmt->fetchColumn();

if ($exists > 0) {
    echo "<p style='color:green;font-family:monospace'>Já existe um administrador registado.</p>";
    exit;
}

// Se formulário enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? 'Admin');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo "<p style='color:red'>⚠️ Email e password são obrigatórios!</p>";
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password_hash, role, created_at)
            VALUES (:name, :email, :password_hash, 'admin', NOW())
        ");

        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password_hash' => $hash
        ]);

        echo "<p style='color:green;font-family:monospace'>✅ Administrador criado com sucesso!</p>";
        echo "<p><b>Email:</b> {$email}</p>";
        echo "<p><b>Password:</b> (a que inseriste)</p>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Seed Admin - AldaLara Connect</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f9f9f9; display:flex; align-items:center; justify-content:center; height:100vh; }
        .form-container { background:#fff; padding:20px 30px; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.1); width:350px; }
        h2 { margin-bottom:15px; text-align:center; }
        label { display:block; margin-top:10px; font-size:14px; }
        input { width:100%; padding:8px; margin-top:5px; border:1px solid #ccc; border-radius:6px; }
        button { margin-top:15px; width:100%; padding:10px; border:none; background:#007bff; color:white; border-radius:6px; cursor:pointer; font-weight:bold; }
        button:hover { background:#0056b3; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>👤 Criar Administrador</h2>
        <form method="POST">
            <label>Nome</label>
            <input type="text" name="name" value="Administrador">

            <label>Email</label>
            <input type="email" name="email" placeholder="admin@alda.local" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit">Criar Admin</button>
        </form>
    </div>
</body>
</html>
