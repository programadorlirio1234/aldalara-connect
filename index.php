<?php include_once __DIR__ . '/config/config.php'; ?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AldaLara Connect 2.0</title>
<link rel="stylesheet" href="assets/css/main.css">
<style>
:root {
    --primary: hsl(210, 80%, 45%);
    --primary-light: hsl(210, 80%, 65%);
    --primary-dark: hsl(210, 80%, 35%);
    --bg: hsl(210, 30%, 95%);
    --text: hsl(210, 20%, 15%);
    --card-shadow: 0 12px 24px rgba(0,0,0,0.2);
}

/* Reset básico */
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: 'Segoe UI', sans-serif;
    background: var(--bg);
    color: var(--text);
    overflow-x: hidden;
}

/* ===== HERO ===== */
.hero {
    height: 100vh;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    background: linear-gradient(135deg, var(--primary-light), var(--primary-dark));
    color: white;
    text-align: center;
    perspective: 1200px;
}

.hero h1 {
    font-size: 3rem;
    margin-bottom: 1rem;
    text-shadow: 0 4px 12px rgba(0,0,0,0.4);
    transform: rotateX(0deg);
    animation: heroText 1.5s ease forwards;
}

.hero p {
    font-size: 1.2rem;
    max-width: 600px;
    margin-bottom: 2rem;
    opacity: 0;
    animation: heroDesc 2s ease forwards 0.5s;
}

.hero button {
    padding: 1rem 2rem;
    font-size: 1rem;
    background: white;
    color: var(--primary);
    border: none;
    border-radius: 12px;
    cursor: pointer;
    font-weight: bold;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    will-change: transform, box-shadow;
}

.hero button:hover {
    transform: translateY(-5px) scale(1.05);
    box-shadow: 0 12px 24px rgba(0,0,0,0.3);
}

/* ===== CARDS DE FUNÇÕES ===== */
.features {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 2rem;
    padding: 4rem 2rem;
    background: var(--bg);
}

.card {
    background: white;
    border-radius: 16px;
    box-shadow: var(--card-shadow);
    padding: 2rem;
    text-align: center;
    transform-style: preserve-3d;
    backface-visibility: hidden;
    transition: transform 0.5s cubic-bezier(.25,.8,.25,1), box-shadow 0.3s ease;
}

.card:hover {
    transform: rotateY(15deg) rotateX(5deg) translateZ(10px);
    box-shadow: 0 16px 32px rgba(0,0,0,0.35);
}

.card h3 {
    margin-bottom: 1rem;
    color: var(--primary-dark);
}

.card p {
    color: var(--text);
}

/* ===== SLIDER DE IMAGENS ===== */
.slider {
    position: relative;
    max-width: 1000px;
    margin: 4rem auto;
    overflow: hidden;
    border-radius: 20px;
    box-shadow: var(--card-shadow);
}

.slides {
    display: flex;
    width: 400%;
    animation: slide 20s infinite;
}

.slide {
    flex: 0 0 100%;
    height: 400px;
    background-size: cover;
    background-position: center;
}

/* ===== KEYFRAMES ===== */
@keyframes slide {
    0%, 20% { transform: translateX(0%); }
    25%, 45% { transform: translateX(-100%); }
    50%, 70% { transform: translateX(-200%); }
    75%, 95% { transform: translateX(-300%); }
    100% { transform: translateX(0%); }
}

@keyframes heroText {
    0% { opacity: 0; transform: rotateX(90deg) translateZ(-100px); }
    100% { opacity: 1; transform: rotateX(0deg) translateZ(0); }
}

@keyframes heroDesc {
    0% { opacity: 0; transform: translateY(20px); }
    100% { opacity: 1; transform: translateY(0); }
}

/* ===== RESPONSIVO ===== */
@media(max-width:768px){
    .hero h1 { font-size: 2.2rem; }
    .hero p { font-size: 1rem; }
    .slides { height: 250px; }
    .slide { height: 250px; }
}
</style>
</head>
<body>

<!-- HERO -->
<section class="hero">
    <h1>AldaLara Connect 2.0</h1>
    <p>Plataforma educacional para gestão de cursos, materiais e projetos, com tecnologia LAMP + Python. Aprenda, interaja e participe!</p>
    <button onclick="window.location.href='<?php echo BASE_URL; ?>login.php'">Entrar</button>

</section>

<!-- SLIDER -->
<section class="slider">
    <div class="slides">
        <div class="slide" style="background-image:url('assets/img/slide1.jpg')"></div>
        <div class="slide" style="background-image:url('assets/img/slide2.jpg')"></div>
        <div class="slide" style="background-image:url('assets/img/slide3.jpg')"></div>
        <div class="slide" style="background-image:url('assets/img/slide4.jpg')"></div>
    </div>
</section>

<!-- CARDS DE FUNCIONALIDADES -->
<section class="features">
    <div class="card">
        <h3>Gestão de Cursos</h3>
        <p>Crie, organize e acompanhe cursos com interface intuitiva e recursos educativos interativos.</p>
    </div>
    <div class="card">
        <h3>Materiais Didáticos</h3>
        <p>Upload, visualização e download de materiais com geração de QR e controle completo de acesso.</p>
    </div>
    <div class="card">
        <h3>Projetos dos Estudantes</h3>
        <p>Submissão, avaliação e leaderboard de projetos, garantindo engajamento e aprendizado contínuo.</p>
    </div>
    <div class="card">
        <h3>Bot Educativo</h3>
        <p>Micro-serviço Python com chatbot para dúvidas e suporte interativo dentro da plataforma.</p>
    </div>
</section>

<script>
// Poderíamos adicionar interatividade JS, parallax, animações on-scroll futuramente
</script>

</body>
</html>
