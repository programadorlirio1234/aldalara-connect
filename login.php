<?php
// public/login.php

include_once __DIR__ . '/config/config.php'; 
require_once BASE_DIR . 'lib/auth.php';

Auth::initSession();

// Gerar CSRF token para usuários não autenticados
if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf'];

// Redireciona se já estiver logado
if (Auth::check()) {
    $user = Auth::user();
    switch ($user['role']) {
        case 'admin':
            header('Location: dashboard.php');
            exit;
        case 'teacher':
            header('Location: teacher_dashboard.php');
            exit;
        case 'student':
            header('Location: student_dashboard.php');
            exit;
        default:
            Auth::logout();
            header('Location: login.php');
            exit;
    }
}

$error = '';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AldaLara Connect</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            overflow: hidden;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px 40px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 360px;
            text-align: center;
            position: relative;
        }

        .login-container img {
            width: 80px;
            margin-bottom: 20px;
        }

        h2 {
            margin: 0 0 20px;
            color: var(--primary-color);
            font-size: 24px;
            font-weight: 700;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        input {
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 8px rgba(13, 71, 161, 0.4);
            outline: none;
        }

        button {
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: var(--primary-color);
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        button:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        button:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .error {
            color: var(--danger-color);
            font-size: 14px;
            margin-top: 10px;
            opacity: 0;
        }

        .error.show {
            opacity: 1;
        }

        .loader {
            display: none;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--primary-color);
            border-radius: 50%;
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
            margin: 10px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 20px;
                max-width: 90%;
            }

            h2 {
                font-size: 20px;
            }

            input, button {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <img src="assets/images/logo.png" alt="AldaLara Connect Logo">
        <h2>👤 AldaLara Connect</h2>
        <form id="loginForm">
            <input type="hidden" name="csrf_token" id="csrfToken" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="email" name="email" id="email" placeholder="Email" required aria-label="Email">
            <input type="password" name="password" id="password" placeholder="Senha" required aria-label="Senha">
            <button type="submit" id="loginBtn">Entrar</button>
        </form>
        <div class="loader" id="loader"></div>
        <?php if ($error): ?>
            <div class="error show"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script>
        // Animar entrada do formulário
        gsap.from('.login-container', { opacity: 0, y: -20, duration: 1, ease: 'power2.out' });

        const loginForm = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');
        const loader = document.getElementById('loader');
        const errorDiv = document.querySelector('.error');
        const csrfTokenInput = document.getElementById('csrfToken');

        // Validação client-side
        function validateForm(email, password) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                showError('Por favor, insira um email válido.');
                return false;
            }
            if (password.length < 6) {
                showError('A senha deve ter pelo menos 6 caracteres.');
                return false;
            }
            if (!csrfTokenInput.value) {
               showError('Token CSRF ausente. Por favor, recarregue a página.');
               return false;
           }
            return true;
        }

        // Exibir erro com animação
        function showError(message) {
            if (errorDiv) {
                errorDiv.innerText = message;
                errorDiv.classList.add('show');
                gsap.fromTo(errorDiv, 
                    { x: 0 }, 
                    { x: -5, duration: 0.1, repeat: 3, yoyo: true, onComplete: () => errorDiv.style.transform = 'translateX(0)' }
                );
            } else {
                const newErrorDiv = document.createElement('div');
                newErrorDiv.className = 'error show';
                newErrorDiv.innerText = message;
                loginForm.insertAdjacentElement('afterend', newErrorDiv);
                gsap.fromTo(newErrorDiv, 
                    { x: 0 }, 
                    { x: -5, duration: 0.1, repeat: 3, yoyo: true, onComplete: () => newErrorDiv.style.transform = 'translateX(0)' }
                );
            }
        }

        // Enviar formulário via AJAX
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const csrfToken = csrfTokenInput.value;

            if (!validateForm(email, password)) return;

            loginBtn.disabled = true;
            loader.style.display = 'block';
            if (errorDiv) errorDiv.classList.remove('show');

            try {
                const response = await axios.post('../api/auth.php?action=login', {
                    email,
                    password,
                    csrf_token: csrfToken
                }, {
                    headers: { 'Content-Type': 'application/json' }
                });

                const { status, message, role, csrf_token } = response.data;

                if (status === 'success') {
                    // csrfTokenInput.value = csrf_token; // Atualizar token CSRF
                    switch (role) {
                        case 'admin':
                            window.location.href = 'dashboard.php';
                            break;
                        case 'teacher':
                            window.location.href = 'teacher_dashboard.php';
                            break;
                        case 'student':
                            window.location.href = 'student_dashboard.php';
                            break;
                        default:
                            showError('Erro: Role inválida.');
                            loginBtn.disabled = false;
                            loader.style.display = 'none';
                    }
                } else {
                    showError(message || 'Erro ao fazer login.');
                    loginBtn.disabled = false;
                    loader.style.display = 'none';
                }
            } catch (error) {
                showError(error.response?.data?.error || 'Erro de conexão.');
                loginBtn.disabled = false;
                loader.style.display = 'none';
            }
        });

        // Animar foco nos inputs
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', () => {
                gsap.to(input, { scale: 1.02, duration: 0.2, ease: 'power1.out' });
            });
            input.addEventListener('blur', () => {
                gsap.to(input, { scale: 1, duration: 0.2, ease: 'power1.out' });
            });
        });
    </script>
</body>
</html>