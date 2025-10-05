// Função para carregar projeto, comentários e status de favorito
function loadProject() {
    if (!projectId) return;
    fetch('../../../student/view_project.php?id=' + projectId)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('projectTitle').innerText = data.title;
                document.getElementById('projectDescription').innerText = data.description;
                if (data.filename_original && data.path) {
                    document.getElementById('projectFile').href = data.path;
                    document.getElementById('projectFile').innerText = data.filename_original;
                } else {
                    document.getElementById('projectFile').style.display = 'none';
                }
                isFavorite = data.isFavorite;
                document.getElementById('favoriteBtn').innerText = isFavorite ? `Desfavoritar (${data.favoriteCount})` : `Favoritar (${data.favoriteCount})`;
                document.getElementById('favoriteBtn').classList.toggle('active', isFavorite);
                document.getElementById('favoriteCount').innerText = data.favoriteCount;

                // Renderizar comentários
                let html = '';
                if (data.comments.length === 0) {
                    html = '<p>Nenhum comentário disponível.</p>';
                } else {
                    data.comments.forEach(c => {
                        html += `<div class="comment-item"><strong>${c.name}</strong>: ${c.comment} <small>${c.created_at}</small></div>`;
                    });
                }
                document.getElementById('commentsList').innerHTML = html;
            } else {
                alert('Erro ao carregar projeto: ' + data.message);
            }
        })
        .catch(error => alert('Erro: ' + error));
}

// Função para favoritar/desfavoritar
document.getElementById('favoriteBtn')?.addEventListener('click', function () {
    fetch('../../../api/toggle_favorite.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ project_id: projectId })
    })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'ok') {
                isFavorite = data.action === 'added';
                document.getElementById('favoriteBtn').innerText = isFavorite ? `Desfavoritar (${data.favoriteCount})` : `Favoritar (${data.favoriteCount})`;
                document.getElementById('favoriteBtn').classList.toggle('active', isFavorite);
                document.getElementById('favoriteCount').innerText = data.favoriteCount;
            } else {
                alert('Erro ao favoritar/desfavoritar: ' + data.message);
            }
        })
        .catch(error => alert('Erro: ' + error));
});

// Função para enviar novo comentário
document.getElementById('commentForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    let comment = document.getElementById('commentText').value;
    if (comment.trim() === '') {
        alert('Comentário vazio');
        return;
    }
    fetch('../../../api/add_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ project_id: projectId, comment: comment })
    })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'ok') {
                document.getElementById('commentText').value = '';
                loadProject();
                alert(data.message);
            } else {
                alert('Erro ao adicionar comentário: ' + data.message);
            }
        })
        .catch(error => alert('Erro: ' + error));
});

// Funções para Modal e AJAX
function generateQR(data) {
    let qrWindow = window.open("", "_blank", "width=300,height=300");
    QRCode.toDataURL(data).then(url => {
        qrWindow.document.write("<img src='" + url + "' style='width:100%;'>");
    });
}

function openModal(id = null) {
    document.getElementById('modalTitle').textContent = id ? 'Editar Projeto' : 'Novo Projeto';
    document.getElementById('projectId').value = id || '';
    document.getElementById('projectTitle').value = '';
    document.getElementById('projectDescription').value = '';
    document.getElementById('projectFile').value = '';
    document.getElementById('currentFile').style.display = 'none';

    if (id) {
        fetch(`../../../student/view_project.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'error') {
                    alert(data.message);
                    return;
                }
                document.getElementById('projectTitle').value = data.title;
                document.getElementById('projectDescription').value = data.description;
                if (data.filename_original) {
                    document.getElementById('currentFile').style.display = 'block';
                    document.getElementById('currentFile').querySelector('span').textContent = data.filename_original;
                }
            })
            .catch(error => alert('Erro ao carregar dados do projeto: ' + error));
    }

    document.getElementById('projectModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('projectModal').style.display = 'none';
}

function saveProject() {
    const form = document.getElementById('projectForm');
    const formData = new FormData(form);

    fetch('../../../admin/save_project.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'ok') {
                alert(data.message);
                closeModal();
                reloadProjects();
            } else {
                alert('Erro ao salvar projeto: ' + data.message);
            }
        })
        .catch(error => alert('Erro: ' + error));
}

function deleteProject(id) {
    if (confirm('Tem certeza que deseja excluir este projeto?')) {
        fetch('../../../admin/delete_project.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=' + id
        })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'ok') {
                    alert(data.message);
                    reloadProjects();
                } else {
                    alert('Erro ao excluir projeto: ' + data.message);
                }
            })
            .catch(error => alert('Erro: ' + error));
    }
}

function reloadProjects() {
    fetch('dashboard.php?action=get_user_projects')
        .then(response => response.text())
        .then(html => {
            document.getElementById('projectsTableBody').innerHTML = html;
        })
        .catch(error => alert('Erro ao atualizar tabela: ' + error));
}

// Inicializar gráficos
const ctx = document.getElementById('engagementChart').getContext('2d');
const engagementChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: chartLabels,
        datasets: [{
            label: 'Uploads últimos 7 dias',
            data: chartData,
            backgroundColor: 'rgba(255,255,255,0.6)',
            borderColor: '#fff',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.2)' } },
            x: { grid: { color: 'rgba(255,255,255,0.2)' } }
        }
    }
});

const gamCtx = document.getElementById('gamificationChart').getContext('2d');
const gamChart = new Chart(gamCtx, {
    type: 'bar',
    data: {
        labels: leaderboardLabels,
        datasets: [{
            label: 'Pontos',
            data: leaderboardData,
            backgroundColor: ['#2196f3', '#1976d2', '#64b5f6', '#42a5f5', '#1e88e5']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.2)' } },
            x: { grid: { color: 'rgba(255,255,255,0.2)' } }
        }
    }
});

// Carregar projeto ao abrir a página
loadProject();

// Carregar tabela de projetos do usuário ao abrir a página
reloadProjects();