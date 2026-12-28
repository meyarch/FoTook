const analyticsElement = document.querySelector('[data-dashboard-analytics]');

if (analyticsElement) {
    const analytics = JSON.parse(analyticsElement.textContent);
    const theme = getComputedStyle(document.documentElement);
    const forest = theme.getPropertyValue('--payment-released').trim() || '#0E3024';
    const gold = theme.getPropertyValue('--payment-refunded').trim() || '#C49A45';
    const slate = theme.getPropertyValue('--payment-held').trim() || '#3B6B8C';
    const active = theme.getPropertyValue('--booking-active').trim() || '#E85D26';
    const terracotta = theme.getPropertyValue('--payment-disputed').trim() || '#B5533C';
    const cream = '#F7F5F0';
    let initialized = false;

    function drawCharts() {
        if (initialized || !window.Chart) return;
        initialized = true;
        const instances = [];
        const grid = 'rgba(26, 28, 26, 0.10)';
        const baseOptions = {
            responsive: true,
            maintainAspectRatio: false,
            resizeDelay: 150,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { labels: { color: '#4d574f', usePointStyle: true, boxWidth: 8, padding: 18 } },
                tooltip: { backgroundColor: '#1A1C1A', titleColor: cream, bodyColor: cream, padding: 11, displayColors: true },
            },
        };
        const donutOptions = {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { position: 'bottom', labels: { color: '#4d574f', usePointStyle: true, boxWidth: 8, padding: 16 } },
                tooltip: baseOptions.plugins.tooltip,
            },
        };

        function createChart(type, config) {
            const canvas = document.querySelector(`[data-dashboard-chart="${type}"]`);
            if (!canvas) return;
            const chart = new window.Chart(canvas, config);
            instances.push(chart);
            return chart;
        }

        if (analytics.earnings) {
            createChart('photographer-trend', {
                type: 'line',
                data: {
                    labels: analytics.earnings.labels,
                    datasets: [
                        {
                            label: 'Released earnings (MYR)',
                            data: analytics.earnings.values,
                            borderColor: forest,
                            backgroundColor(context) {
                                const chart = context.chart;
                                if (!chart.chartArea) return 'rgba(18, 55, 42, 0.12)';
                                const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
                                gradient.addColorStop(0, 'rgba(18, 55, 42, 0.24)');
                                gradient.addColorStop(1, 'rgba(18, 55, 42, 0.015)');
                                return gradient;
                            },
                            fill: true,
                            tension: 0.38,
                            borderWidth: 2.5,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            yAxisID: 'earnings',
                        },
                        {
                            label: 'Completed sessions',
                            data: analytics.completed.values,
                            borderColor: gold,
                            backgroundColor: gold,
                            borderDash: [6, 4],
                            pointStyle: 'rectRot',
                            tension: 0.35,
                            borderWidth: 2,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            yAxisID: 'sessions',
                        },
                    ],
                },
                options: {
                    ...baseOptions,
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#68736b' } },
                        earnings: { axis: 'y', beginAtZero: true, grid: { color: grid, borderDash: [4, 5] }, ticks: { color: '#68736b', callback: value => `MYR ${Number(value).toLocaleString()}` } },
                        sessions: { axis: 'y', beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { color: '#68736b', precision: 0 } },
                    },
                    plugins: {
                        ...baseOptions.plugins,
                        tooltip: { ...baseOptions.plugins.tooltip, callbacks: { label: item => item.dataset.yAxisID === 'earnings' ? ` ${item.dataset.label}: MYR ${Number(item.raw).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` : ` ${item.dataset.label}: ${item.raw}` } },
                    },
                },
            });
            const bookingTotal = analytics.bookingStatus.values.reduce((total, value) => total + Number(value), 0);
            createChart('photographer-status', {
                type: 'doughnut',
                data: {
                    labels: analytics.bookingStatus.labels,
                    datasets: [{
                        data: analytics.bookingStatus.values,
                        backgroundColor: analytics.bookingStatus.labels.map(label => ({
                            Pending: slate,
                            Active: active,
                            Completed: forest,
                            'Refunded / Cancelled': gold,
                            Disputed: terracotta,
                        })[label] ?? forest),
                        borderColor: '#FFFEFA',
                        borderWidth: 3,
                        hoverOffset: 5,
                    }],
                },
                options: {
                    ...donutOptions,
                    plugins: { ...donutOptions.plugins, legend: { display: false } },
                },
                plugins: [{
                    id: 'photographerBookingTotal',
                    afterDraw(chart) {
                        const { ctx, chartArea } = chart;
                        if (!chartArea) return;
                        const centerX = (chartArea.left + chartArea.right) / 2;
                        const centerY = (chartArea.top + chartArea.bottom) / 2;
                        ctx.save();
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        ctx.fillStyle = forest;
                        ctx.font = '600 26px Inter, Arial, sans-serif';
                        ctx.fillText(bookingTotal.toLocaleString(), centerX, centerY - 8);
                        ctx.fillStyle = '#68736b';
                        ctx.font = '12px Inter, Arial, sans-serif';
                        ctx.fillText('bookings', centerX, centerY + 15);
                        ctx.restore();
                    },
                }],
            });
        } else {
            const growthChart = createChart('admin-growth', {
                type: 'bar',
                data: { labels: analytics.bookings.labels, datasets: [] },
                options: {
                    ...baseOptions,
                    plugins: { ...baseOptions.plugins, legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#68736b' } },
                        y: { axis: 'y', beginAtZero: true, grid: { color: grid, borderDash: [4, 5] }, ticks: { color: '#68736b', precision: 0 } },
                    },
                },
            });

            function setGrowthMode(mode) {
                const isBookings = mode === 'bookings';
                const isEscrow = mode === 'escrow';
                const label = isBookings ? 'Bookings' : isEscrow ? 'Payments held (MYR)' : 'Released platform revenue (MYR)';
                const values = isBookings ? analytics.bookings.values : isEscrow ? analytics.escrowVolume.values : analytics.releasedRevenue.values;
                const color = isBookings ? forest : isEscrow ? slate : gold;
                const fill = isEscrow ? ['rgba(59, 110, 140, 0.20)', 'rgba(59, 110, 140, 0.015)'] : ['rgba(200, 155, 84, 0.22)', 'rgba(200, 155, 84, 0.015)'];

                growthChart.config.type = isBookings ? 'bar' : 'line';
                growthChart.data.datasets = [{
                    label,
                    data: values,
                    backgroundColor: isBookings ? forest : (context) => {
                        const area = context.chart.chartArea;
                        if (!area) return fill[0];
                        const gradient = context.chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
                        gradient.addColorStop(0, fill[0]);
                        gradient.addColorStop(1, fill[1]);
                        return gradient;
                    },
                    borderColor: color,
                    borderWidth: isBookings ? 0 : 2.5,
                    borderRadius: isBookings ? 6 : 0,
                    maxBarThickness: 36,
                    fill: !isBookings,
                    tension: 0.38,
                    pointRadius: isBookings ? 0 : 3,
                    pointHoverRadius: isBookings ? 0 : 5,
                }];
                growthChart.options.scales.y = {
                    axis: 'y',
                    beginAtZero: true,
                    grid: { color: grid, borderDash: [4, 5] },
                    ticks: isBookings
                        ? { color: '#68736b', precision: 0 }
                        : { color: '#68736b', callback: value => `MYR ${Number(value).toLocaleString()}` },
                };
                growthChart.options.plugins.tooltip = {
                    ...baseOptions.plugins.tooltip,
                    callbacks: { label: item => isBookings
                        ? ` ${item.dataset.label}: ${Number(item.raw).toLocaleString()} bookings`
                        : ` ${item.dataset.label}: MYR ${Number(item.raw).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` },
                };
                growthChart.canvas.setAttribute('aria-label', `Monthly ${label.toLowerCase()} for the last six months`);
                growthChart.update();
                document.querySelectorAll('[data-admin-chart-mode]').forEach(button => {
                    button.setAttribute('aria-pressed', String(button.dataset.adminChartMode === mode));
                });
            }

            document.querySelectorAll('[data-admin-chart-mode]').forEach(button => {
                button.addEventListener('click', () => setGrowthMode(button.dataset.adminChartMode));
            });
            setGrowthMode('bookings');

            const outcomeTotal = analytics.bookingOutcomes.total;
            const outcomeCenter = {
                id: 'bookingOutcomeTotal',
                afterDraw(chart) {
                    const { ctx, chartArea } = chart;
                    if (!chartArea) return;
                    const centerX = (chartArea.left + chartArea.right) / 2;
                    const centerY = (chartArea.top + chartArea.bottom) / 2;
                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillStyle = forest;
                    ctx.font = '600 26px Inter, Arial, sans-serif';
                    ctx.fillText(Number(outcomeTotal).toLocaleString(), centerX, centerY - 8);
                    ctx.fillStyle = '#68736b';
                    ctx.font = '12px Inter, Arial, sans-serif';
                    ctx.fillText('bookings', centerX, centerY + 15);
                    ctx.restore();
                },
            };
            createChart('admin-outcomes', {
                type: 'doughnut',
                data: {
                    labels: analytics.bookingOutcomes.labels,
                    datasets: [{
                        data: analytics.bookingOutcomes.values,
                        backgroundColor: analytics.bookingOutcomes.labels.map(label => ({
                            'Released / Completed': forest,
                            'Payment Held / Active': slate,
                            'Refunded / Cancelled': gold,
                            'Disputed / Complaint': terracotta,
                        })[label] ?? forest),
                        borderColor: '#FFFEFA',
                        borderWidth: 3,
                        hoverOffset: 5,
                    }],
                },
                options: {
                    ...donutOptions,
                    plugins: {
                        ...donutOptions.plugins,
                        legend: { display: false },
                    },
                },
                plugins: [outcomeCenter],
            });
        }

        window.addEventListener('pagehide', () => instances.forEach(chart => chart.destroy()), { once: true });
    }

    if (window.Chart) {
        drawCharts();
    } else {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
        script.onload = drawCharts;
        script.onerror = () => document.querySelectorAll('[data-dashboard-chart]').forEach((canvas) => {
            const message = document.createElement('p');
            message.className = 'chart-empty';
            message.textContent = 'Charts are temporarily unavailable.';
            canvas.replaceWith(message);
        });
        script.async = true;
        document.head.append(script);
    }
}
