(() => {
    const status = document.getElementById('dashboard-charts-status');
    const colors = ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1', '#0dcaf0'];

    const createDashboardChart = (canvasId, type) => {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        let labels;
        let values;
        try {
            labels = JSON.parse(canvas.dataset.labels || '[]');
            values = JSON.parse(canvas.dataset.values || '[]').map((value) => Number(value) || 0);
        } catch (_) {
            return;
        }

        if (!Array.isArray(labels) || !Array.isArray(values) || labels.length === 0 || labels.length !== values.length) return;

        new window.Chart(canvas, {
            type,
            data: {
                labels,
                datasets: [{
                    label: 'Nombre',
                    data: values,
                    backgroundColor: labels.map((_, index) => colors[index % colors.length]),
                    borderRadius: type === 'bar' ? 6 : 0,
                    maxBarThickness: 42,
                    borderWidth: type === 'doughnut' ? 2 : 0,
                    borderColor: '#fff',
                }],
            },
            options: {
                indexAxis: type === 'bar' ? 'y' : 'x',
                maintainAspectRatio: false,
                responsive: true,
                cutout: type === 'doughnut' ? '58%' : undefined,
                plugins: {
                    legend: { display: type === 'doughnut', position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.label}: ${context.parsed.x ?? context.parsed}`,
                        },
                    },
                },
                scales: type === 'bar' ? {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: 'rgba(108, 117, 125, 0.15)' },
                    },
                    y: { grid: { display: false } },
                } : {},
            },
        });
    };

    const renderCharts = () => {
        createDashboardChart('dashboard-stats-chart', 'bar');
        createDashboardChart('dashboard-stats-share-chart', 'doughnut');
        if (status) status.hidden = true;
    };

    const showChartError = () => {
        if (status) status.textContent = 'Les graphiques ne sont pas disponibles pour le moment.';
    };

    const loadChartJs = () => {
        if (typeof window.Chart === 'function') {
            renderCharts();
            return;
        }

        const script = document.createElement('script');
        script.src = '/assets/js/chart.umd.min.js';
        script.onload = renderCharts;
        script.onerror = showChartError;
        document.head.appendChild(script);
    };

    if (document.readyState === 'complete') {
        window.setTimeout(loadChartJs, 0);
    } else {
        window.addEventListener('load', loadChartJs, { once: true });
    }
})();
