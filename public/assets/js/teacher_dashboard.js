gsap.from('.container', { opacity: 0, y: -20, duration: 1, ease: 'power2.out' });

const classesTableBody = document.querySelector('#classesTable tbody');
const loader = document.getElementById('loader');

async function loadClasses() {
    loader.style.display = 'block';
    try {
        const response = await axios.get(API_CLASSES, {
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN }
        });

        classesTableBody.innerHTML = '';

        if (response.data.success && response.data.classes?.length) {
            response.data.classes.forEach((c, index) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${c.name}</td>
                    <td>${c.student_count}</td>
                    <td><button onclick="openClass(${c.id})">Ver Alunos</button></td>
                `;
                classesTableBody.appendChild(tr);

                gsap.from(tr, { 
                    opacity: 0, 
                    y: 10, 
                    duration: 0.5, 
                    ease: 'power1.out', 
                    delay: 0.1 * index 
                });
            });
        } else {
            classesTableBody.innerHTML = `
                <tr><td colspan="3" class="no-data">Nenhuma turma encontrada</td></tr>
            `;
        }

    } catch (error) {
        classesTableBody.innerHTML = `
            <tr><td colspan="3" class="no-data">Erro ao carregar turmas</td></tr>
        `;
        console.error('Erro:', error.response?.data?.error || error.message);
    } finally {
        loader.style.display = 'none';
    }
}

function openClass(classId) {
    window.location.href = `${PAGE_CLASS_VIEW}?class_id=${classId}`;
}

loadClasses();
