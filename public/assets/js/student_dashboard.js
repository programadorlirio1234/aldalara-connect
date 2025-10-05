// public/assets/js/student_dashboard.js

function renderChart(ctxId, config) {
    const ctx = document.getElementById(ctxId)?.getContext('2d');
    if (!ctx) return;
    return new Chart(ctx, config);
}

// ----------- Gráfico de Gamificação -----------
axios.get(API_LEADERBOARD)
    .then(res => {
        if (res.data.status === 'ok') {
            const { labels, values } = res.data;
            renderChart('gamificationChart', {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Pontos',
                        data: values,
                        backgroundColor: ['#42a5f5', '#1e88e5', '#64b5f6', '#1976d2', '#2196f3'],
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => `${ctx.formattedValue} pontos`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, color: '#e0e0e0' },
                            grid: { color: 'rgba(255,255,255,0.2)' }
                        },
                        x: {
                            ticks: { color: '#e0e0e0' },
                            grid: { color: 'rgba(255,255,255,0.2)' }
                        }
                    }
                }
            });
        } else {
            console.error('Erro ao carregar gráfico de gamificação:', res.data.message);
        }
    })
    .catch(err => console.error('Erro ao carregar gráfico de gamificação:', err));

// ----------- Gráfico de Uploads últimos 7 dias -----------
axios.get(API_UPLOADS)
    .then(res => {
        if (res.data.status === 'ok') {
            const { labels, data } = res.data;
            renderChart('uploadsChart', {
                type: 'line',
                data: {
                    labels: labels.map(d => new Date(d).toLocaleDateString('pt-PT', {
                        weekday: 'short',
                        day: 'numeric'
                    })),
                    datasets: [{
                        label: 'Uploads',
                        data,
                        fill: true,
                        backgroundColor: 'rgba(33, 150, 243, 0.2)',
                        borderColor: '#1e88e5',
                        borderWidth: 2,
                        tension: 0.3,
                        pointBackgroundColor: '#1e88e5'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: true,
                            labels: { color: '#e0e0e0' }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, color: '#e0e0e0' },
                            grid: { color: 'rgba(255,255,255,0.2)' }
                        },
                        x: {
                            ticks: { color: '#e0e0e0' },
                            grid: { color: 'rgba(255,255,255,0.2)' }
                        }
                    }
                }
            });
        } else {
            console.error('Erro ao carregar gráfico de uploads:', res.data.message);
        }
    })
    .catch(err => console.error('Erro ao carregar gráfico de uploads:', err));
