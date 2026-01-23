<script>
    $(function() {
        var ctx = document.getElementById('itemsBodegaChart').getContext('2d');
        var myChart = new Chart(ctx, {
            type: 'doughnut', // Puedes cambiar a 'bar' si prefieres barras
            data: {
                labels: {!! json_encode($labels) !!},
                datasets: [{
                    data: {!! json_encode($counts) !!},
                    backgroundColor: ['#17A2B8', '#28A745', '#FFC107', '#DC3545', '#6C757D'],
                    borderWidth: 1,
                    hoverOffset: 10
                }]
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    });

    var ctxCompra = document.getElementById('comprasEstadoChart').getContext('2d');
    var comprasChart = new Chart(ctxCompra, {
        type: 'bar',
        data: {
            labels: {!! json_encode($estadosCompra) !!},
            datasets: [{
                label: 'Cantidad de Solicitudes',
                data: {!! json_encode($countsCompra) !!},
                backgroundColor: [
                    '#BDBDBD', // Pendiente - Gris
                    '#8BC34A', // Aprobado - Verde Lima
                    '#F88379', // Rechazado - Coral
                    '#90CAF9' // Recibido - Celeste
                ],
                borderRadius: 5
            }]
        },
        options: {
            indexAxis: 'y', // <--- convierte las barras en horizontales
            maintainAspectRatio: false,
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                },
                y: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    var ctxSuministro = document.getElementById('suministrosLineChart').getContext('2d');
    var suministrosChart = new Chart(ctxSuministro, {
        type: 'line', // Cambio de radar a línea
        data: {
            labels: {!! json_encode($estadosSuministro) !!},
            datasets: [{
                label: 'Solicitudes',
                data: {!! json_encode($countsSuministro) !!},
                borderColor: '#28A745', // Verde
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                fill: true,
                tension: 0.4, // Esto hace que la línea sea curva y suave
                pointRadius: 5,
                pointBackgroundColor: '#28A745'
            }]
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
</script>
