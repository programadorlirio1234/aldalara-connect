<?php
// public/logout.php
require_once __DIR__ . '/../lib/auth.php';

// Inicia sessão se não estiver ativa
Auth::initSession();

// Destrói a sessão do usuário
if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    session_destroy();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Saindo - AldaLara Connect</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: linear-gradient(135deg, #1976d2, #0d47a1);
            color: #fff;
            flex-direction: column;
        }

        .spinner {
            border: 6px solid rgba(255, 255, 255, 0.3);
            border-top: 6px solid #fff;
            border-radius: 50%;
            width: 80px;
            height: 80px;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        h1 {
            font-size: 24px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="spinner"></div>
    <h1>Saindo do AldaLara Connect...</h1>

    <script>
        // Redireciona para login após 1.5 segundos
        setTimeout(() => {
            window.location.href = 'login.php';
        }, 1500);
    </script>
</body>
</html>