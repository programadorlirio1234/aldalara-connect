function toggleFavorite(projectId, btn) {
    axios.post(API_TOGGLE_FAVORITE, { project_id: projectId }, {
        headers: { 'Content-Type': 'application/json' }
    })
    .then(res => {
        if (res.data.status === 'ok') {
            if (res.data.action === 'added') {
                btn.classList.add('active');
                btn.innerText = `Desfavoritar (${res.data.favoriteCount})`;
            } else {
                btn.classList.remove('active');
                btn.innerText = `Favoritar (${res.data.favoriteCount})`;
            }
        } else {
            alert('Erro ao favoritar/desfavoritar: ' + res.data.message);
        }
    })
    .catch(error => alert('Erro: ' + error));
}

function addComment(projectId) {
    let text = document.getElementById('commentText').value;
    if (text.trim() === '') return alert('Comentário vazio');
    axios.post(API_ADD_COMMENT, { project_id: projectId, comment: text }, {
        headers: { 'Content-Type': 'application/json' }
    })
    .then(res => {
        if (res.data.status === 'ok') {
            alert(res.data.message);
            document.getElementById('commentText').value = '';
            location.reload();
        } else {
            alert('Erro ao adicionar comentário: ' + res.data.message);
        }
    })
    .catch(error => alert('Erro: ' + error));
}

function openModal(id) {
    document.getElementById('modalTitle').textContent = 'Editar Projeto';
    document.getElementById('projectId').value = id;
    document.getElementById('projectTitle').value = '';
    document.getElementById('projectDescription').value = '';
    document.getElementById('projectFile').value = '';
    document.getElementById('currentFile').style.display = 'none';

    fetch(API_VIEW_PROJECT + '?id=' + id)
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
            document.getElementById('projectModal').style.display = 'flex';
        })
        .catch(error => alert('Erro ao carregar dados do projeto: ' + error));
}

function closeModal() {
    document.getElementById('projectModal').style.display = 'none';
}

function saveProject() {
    const form = document.getElementById('projectForm');
    const formData = new FormData(form);

    fetch(API_SAVE_PROJECT, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'ok') {
            alert(data.message);
            closeModal();
            location.reload();
        } else {
            alert('Erro ao salvar projeto: ' + data.message);
        }
    })
    .catch(error => alert('Erro: ' + error));
}

function deleteProject(id) {
    if (confirm('Tem certeza que deseja excluir este projeto?')) {
        fetch(API_DELETE_PROJECT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + id
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'ok') {
                alert(data.message);
                location.href = MANAGE_PROJECTS_PAGE;
            } else {
                alert('Erro ao excluir projeto: ' + data.message);
            }
        })
        .catch(error => alert('Erro: ' + error));
    }
}

function generateQR(data) {
    let qrWindow = window.open("", "_blank", "width=300,height=300");
    QRCode.toDataURL(data).then(url => {
        qrWindow.document.write("<img src='" + url + "' style='width:100%;'>");
    });
}