// resources/js/shared/charts.js
// Every TEOS chart goes through here. Chart.js is loaded only on pages that have a chart
// (<canvas data-teos-chart='{"type": "bars", ...}'>), and every colour comes from the theme tokens.
// Style from the teacher reference: thin paired bars with rounded tops, dashed grid lines, small grey
// axis labels, no chart legend (the page draws a dot legend), a dark navy tooltip. Each chart has a
// "view as table" alternative in the page itself.
//
// Chart data: { type: 'bars' | 'donut' | 'line', labels: [...], series: [{ label, data, tone }], unit: '%' }
// tone: 'primary' | 'secondary' | 'green' | 'muted' | 'success' | 'warning' | 'danger' | 'level-ee' ...

const token = (name) => getComputedStyle(document.documentElement).getPropertyValue('--teos-' + name).trim();
const rgba = (name, alpha) => `rgba(${token(name + '-rgb')}, ${alpha})`;

const TONES = { primary: 'primary', secondary: 'secondary', green: 'green', muted: 'border-strong', success: 'success-fill', warning: 'warning-fill', danger: 'danger-fill' };
const toneColour = (tone) => token(TONES[tone] || tone || 'primary');

function options(config, Chart) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const unit = config.unit || '';

    Chart.defaults.font.family = token('font-body');
    Chart.defaults.font.size = 11;
    Chart.defaults.color = token('muted');

    const tooltip = {
        backgroundColor: token('ink'),
        titleColor: token('surface'),
        bodyColor: token('surface'),
        padding: 10,
        cornerRadius: 8,
        displayColors: false,
        callbacks: { label: (context) => `${context.dataset.label}: ${context.parsed.y ?? context.parsed}${unit}` },
    };

    const base = {
        responsive: true,
        maintainAspectRatio: false,
        animation: reduced ? false : { duration: 500, easing: 'easeOutQuart' },
        plugins: { legend: { display: false }, tooltip },
    };

    if (config.type === 'donut') {
        tooltip.callbacks.label = (context) => `${context.label}: ${context.parsed}${unit}`;

        return { ...base, cutout: '72%' };
    }

    const cartesian = {
        ...base,
        interaction: { mode: 'index', intersect: false },
        scales: {
            // Flat labels; on a narrow phone some are skipped rather than tilted.
            x: { grid: { display: false }, border: { display: false }, ticks: { color: token('subtle'), maxRotation: 0, autoSkip: true, autoSkipPadding: 12 } },
            y: {
                beginAtZero: true,
                suggestedMax: config.max,
                // Chart.js 4: border.dash draws the grid lines dashed.
                border: { display: false, dash: [4, 4] },
                grid: { color: rgba('border-strong', 0.9), drawTicks: false },
                ticks: { color: token('subtle'), padding: 8, maxTicksLimit: 5, callback: (value) => value + unit },
            },
        },
    };

    // Horizontal bars (a ranking, e.g. who is absent most): names down the side, values along the bottom.
    if (config.horizontal) {
        const { x, y } = cartesian.scales;
        cartesian.indexAxis = 'y';
        cartesian.scales = { x: { ...y, ticks: { ...y.ticks, precision: 0 } }, y: { ...x, ticks: { ...x.ticks, color: token('text') } } };
        cartesian.plugins.tooltip.callbacks.label = (context) => `${context.dataset.label}: ${context.parsed.x}${unit}`;
    }

    return cartesian;
}

function datasets(config) {
    return config.series.map((series) => {
        const colour = toneColour(series.tone);

        if (config.type === 'donut') {
            return { label: series.label, data: series.data, backgroundColor: series.tones.map(toneColour), borderWidth: 0 };
        }

        if (config.type === 'line') {
            return { label: series.label, data: series.data, borderColor: colour, backgroundColor: colour, borderWidth: 2.5, tension: 0.35, pointRadius: config.labels.length <= 8 ? 3.5 : 0, pointHoverRadius: 5, spanGaps: true };
        }

        return { label: series.label, data: series.data, backgroundColor: colour, borderRadius: 4, borderSkipped: false, barThickness: config.horizontal ? 12 : 'flex', maxBarThickness: config.horizontal ? 14 : 18, barPercentage: 0.85, categoryPercentage: 0.55 };
    });
}

// Level bands behind a line chart (EE / ME / AE / BE percentage ranges), faint, drawn before the data.
function bandsPlugin(bands) {
    return {
        id: 'teosBands',
        beforeDatasetsDraw(chart) {
            const { ctx, chartArea, scales } = chart;

            ctx.save();
            bands.forEach((band) => {
                const top = scales.y.getPixelForValue(band.to);
                const bottom = scales.y.getPixelForValue(band.from);
                ctx.fillStyle = rgba(band.tone, 0.1);
                ctx.fillRect(chartArea.left, top, chartArea.right - chartArea.left, bottom - top);
            });
            ctx.restore();
        },
    };
}

export function initCharts() {
    const canvases = document.querySelectorAll('canvas[data-teos-chart]');

    if (!canvases.length) {
        return;
    }

    // Loaded after the page is interactive, as its own cached file.
    import('chart.js/auto').then(({ default: Chart }) => {
        canvases.forEach((canvas) => {
            const config = JSON.parse(canvas.getAttribute('data-teos-chart'));
            const chartOptions = options(config, Chart);

            canvas.teosChart = new Chart(canvas, {
                type: config.type === 'donut' ? 'doughnut' : config.type === 'line' ? 'line' : 'bar',
                data: { labels: config.labels, datasets: datasets(config) },
                options: chartOptions,
                plugins: config.bands ? [bandsPlugin(config.bands)] : [],
            });
        });

        // Redraw with the other theme's colours when the teacher switches it in Settings.
        document.addEventListener('teos:theme', () => window.location.reload(), { once: true });
    });
}
