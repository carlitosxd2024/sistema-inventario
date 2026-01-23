<script>
    $(function() {
        // 1. Gráfico de MIS COMPRAS (Barras)
        var ctxPC = document.getElementById('misComprasChart').getContext('2d');
        new Chart(ctxPC, {
            type: 'bar',
            data: {
                labels: {!! json_encode($estadosCompraPersonal) !!},
                datasets: [{
                    label: 'Mis Solicitudes',
                    data: {!! json_encode($countsCompraPersonal) !!},
                    backgroundColor: [
                        '#BDBDBD',
                        '#28A745',
                        '#DC3545',
                        '#007BFF'
                    ],
                    borderRadius: 5
                }]
            },
            options: {
                maintainAspectRatio: false,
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
                    }
                }
            }
        });

        // 2. Gráfico de MIS SUMINISTROS (Doughnut)
        var ctxPS = document.getElementById('misSuministrosChart').getContext('2d');
        new Chart(ctxPS, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($estadosSuministroPersonal) !!},
                datasets: [{
                    data: {!! json_encode($countsSuministroPersonal) !!},
                    backgroundColor: [
                        '#FFC107',
                        '#28A745',
                        '#17A2B8'
                    ],
                    hoverOffset: 10
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    });
</script>
