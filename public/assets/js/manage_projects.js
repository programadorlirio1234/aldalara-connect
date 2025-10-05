function openModal(id) {
    document.getElementById(id).classList.add('active');
    gsap.from('.modal-content', { opacity: 0, y: -50, duration: 0.3, ease: 'power2.out' });
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
    document.getElementById('projectId').value = '';
    document.getElementById('projectTitle').value = '';
    document.getElementById('projectDesc').value = '';
}

function editProject(id, title, desc) {
    openModal('addProjectModal');
    document.getElementById('modalTitle').innerText = 'Editar Projeto';
    document.getElementById('projectId').value = id;
    document.getElementById('projectTitle').value = title;
    document.getElementById('projectDesc').value = desc;
}

function saveProject() {
    const id = document.getElementById('projectId').value;
    const title = document.getElementById('projectTitle').value;
    const desc = document.getElementById('projectDesc').value;
    const file = document.getElementById('projectFile').files[0];

    const formData = new FormData();
    formData.append('id', id);
    formData.append('title', title);
    formData.append('description', desc);
    if (file) formData.append('file', file);

    axios.post('../../../admin/save_project.php', formData, { headers: { 'Content-Type': 'multipart/form-data' } })
        .then(res => {
            alert(res.data.message);
            if(res.data.status === 'ok') location.reload();
        }).catch(err => console.error(err));
}

function deleteProject(id) {
    if(confirm('Deseja realmente excluir este projeto?')) {
        axios.post('../../../admin/delete_project.php', { id })
            .then(res => {
                alert(res.data.message);
                if(res.data.status === 'ok') location.reload();
            }).catch(err => console.error(err));
    }
}