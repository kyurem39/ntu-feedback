document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Weekly Chart (Bar)
    const ctxWeekly = document.getElementById('weeklyChart').getContext('2d');
    new Chart(ctxWeekly, {
        type: 'bar',
        data: {
            labels: CHART_DATA.weekly.labels,
            datasets: [{
                label: 'Số phản ánh mới',
                data: CHART_DATA.weekly.data,
                backgroundColor: 'royalblue',
                borderRadius: 4,
                barThickness: 30
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { 
                        color: 'whitesmoke'
                    }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });

    // 2. Category Chart (Doughnut)
    const ctxCategory = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctxCategory, {
        type: 'doughnut',
        data: {
            labels: CHART_DATA.categories.labels,
            datasets: [{
                data: CHART_DATA.categories.data,
                backgroundColor: [
                    'royalblue',
                    'crimson',
                    'orange',
                    'mediumseagreen',
                    'mediumpurple',
                    'slategrey'
                ],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: { boxWidth: 12, padding: 15 }
                }
            },
            layout: {
                padding: 10
            }
        }
    });

});