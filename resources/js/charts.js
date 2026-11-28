import {
    BarController, BarElement, CategoryScale, Chart, Legend, LinearScale,
    LineController, LineElement, PointElement, Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip, Legend);

// Warna peran (lihat palet tervalidasi di docs): seri 1 biru, seri 2 oranye, besaran tunggal = biru tema.
const C = {
    series1: '#257de0',
    series2: '#f47230',
    magnitude: '#3489d3',
    text: '#334155',
    muted: '#64748b',
    grid: '#e2e8f0',
    surface: '#ffffff',
};

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.font.size = 12;
Chart.defaults.color = C.muted;

const tooltip = {
    backgroundColor: '#0f172a',
    padding: 10,
    cornerRadius: 8,
    titleFont: { weight: '600' },
    displayColors: true,
    boxPadding: 4,
};

const axes = (indexAxis = 'x') => {
    const value = {
        beginAtZero: true,
        ticks: { precision: 0, color: C.muted },
        grid: { color: C.grid, drawTicks: false },
        border: { display: false },
    };
    const category = { ticks: { color: C.text }, grid: { display: false }, border: { color: C.grid } };

    return indexAxis === 'x' ? { x: category, y: value } : { x: value, y: category };
};

function trend(el, data) {
    new Chart(el, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Pengajuan masuk', data: data.submitted, borderColor: C.series1, backgroundColor: C.series1,
                    borderWidth: 2, pointRadius: 3, pointHoverRadius: 6, pointBorderColor: C.surface, pointBorderWidth: 2, cubicInterpolationMode: 'monotone',
                },
                {
                    label: 'Surat terbit', data: data.issued, borderColor: C.series2, backgroundColor: C.series2,
                    borderWidth: 2, borderDash: [6, 4], pointRadius: 3, pointHoverRadius: 6, pointBorderColor: C.surface, pointBorderWidth: 2, cubicInterpolationMode: 'monotone',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top', align: 'start', labels: { usePointStyle: true, pointStyle: 'line', color: C.text, boxWidth: 24 } },
                tooltip,
            },
            scales: axes('x'),
        },
    });
}

function perType(el, data) {
    new Chart(el, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Surat terbit', data: data.values, backgroundColor: C.magnitude,
                borderRadius: 4, borderSkipped: 'start', barPercentage: 0.7, categoryPercentage: 0.9,
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip },
            scales: axes('y'),
        },
    });
}

export function renderCharts() {
    const source = document.getElementById('chart-data');
    if (!source) return;
    const data = JSON.parse(source.textContent);
    document.querySelectorAll('[data-chart]').forEach((el) => {
        if (el.dataset.chart === 'trend') trend(el, data.trend);
        if (el.dataset.chart === 'per-type') perType(el, data.perType);
    });
}
