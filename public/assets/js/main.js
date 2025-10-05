/**
 * AldaLara Connect 2.0 - JavaScript Global
 * Funções gerais para interatividade nas páginas públicas
 */

document.addEventListener('DOMContentLoaded', () => {
    // Validação de formulários (login e register)
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', (event) => {
            const email = form.querySelector('input[type="email"]');
            const password = form.querySelector('input[type="password"]');
            const name = form.querySelector('input[type="text"]');
            const type = form.querySelector('select[name="type"]');

            // Validação para login
            if (form.action.includes('login.php')) {
                if (email && !email.value.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                    event.preventDefault();
                    showError(email, 'Por favor, insira um email válido.');
                    return;
                }
                if (password && password.value.length < 8) {
                    event.preventDefault();
                    showError(password, 'A senha deve ter pelo menos 8 caracteres.');
                    return;
                }
            }

            // Validação para registro
            if (form.action.includes('register.php')) {
                if (name && !name.value.match(/^[a-zA-Z\s]{2,255}$/)) {
                    event.preventDefault();
                    showError(name, 'Nome inválido. Use apenas letras e espaços (2-255 caracteres).');
                    return;
                }
                if (email && !email.value.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                    event.preventDefault();
                    showError(email, 'Por favor, insira um email válido.');
                    return;
                }
                if (password && password.value.length < 8) {
                    event.preventDefault();
                    showError(password, 'A senha deve ter pelo menos 8 caracteres.');
                    return;
                }
                if (type && !['Aluno', 'Professor'].includes(type.value)) {
                    event.preventDefault();
                    showError(type, 'Selecione um tipo de usuário válido.');
                    return;
                }
            }
        });
    });

    // Função para exibir mensagens de erro
    function showError(input, message) {
        const formGroup = input.closest('.mb-3');
        let errorDiv = formGroup.querySelector('.invalid-feedback');
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.className = 'invalid-feedback';
            formGroup.appendChild(errorDiv);
        }
        errorDiv.textContent = message;
        input.classList.add('is-invalid');
        input.addEventListener('input', () => {
            input.classList.remove('is-invalid');
            errorDiv.textContent = '';
        }, { once: true });
    }

    // Animação suave para botões
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', () => {
            button.style.transform = 'translateY(-2px)';
            button.style.transition = 'transform 0.2s ease';
        });
        button.addEventListener('mouseleave', () => {
            button.style.transform = 'translateY(0)';
        });
    });

    // Garantir que o vídeo na index seja responsivo
    const video = document.querySelector('video');
    if (video) {
        video.addEventListener('loadedmetadata', () => {
            video.style.maxWidth = '100%';
        });
    }
});