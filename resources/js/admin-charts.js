/**
 * Graphiques de la console admin (admin/analytics.blade.php).
 *
 * Chart.js est bundlé par Vite au lieu d'être chargé depuis cdnjs. La vue ne
 * fournit plus que les données, via un <script type="application/json"> —
 * pas de code exécutable généré en Blade, ce qui rend la page compatible avec
 * une CSP sans 'unsafe-inline'.
 */
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

Chart.defaults.color = 'rgba(255,255,255,0.35)';
Chart.defaults.font.family = 'Figtree, sans-serif';
Chart.defaults.font.size = 10;

const GRID = 'rgba(255,255,255,0.05)';

const DONUT_COLORS = [
    'rgba(255,94,108,0.8)',
    'rgba(168,85,247,0.8)',
    'rgba(255,193,69,0.8)',
    'rgba(34,197,94,0.8)',
    'rgba(59,130,246,0.8)',
    'rgba(236,72,153,0.8)',
];

function lineChart(id, label, labels, data, color, fillColor) {
    const ctx = document.getElementById(id);
    if (!ctx) return;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label,
                data,
                borderColor: color,
                backgroundColor: fillColor,
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 4,
                tension: 0.4,
                fill: true,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
            scales: {
                x: { grid: { color: GRID }, ticks: { maxTicksLimit: 8 } },
                y: { grid: { color: GRID }, beginAtZero: true, ticks: { precision: 0 } },
            },
        },
    });
}

function donutChart(id, labels, data) {
    const ctx = document.getElementById(id);
    if (!ctx) return;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data,
                backgroundColor: DONUT_COLORS,
                borderColor: 'rgba(15,13,46,0.8)',
                borderWidth: 2,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 10, padding: 10, font: { size: 10 } } },
            },
            cutout: '65%',
        },
    });
}

function init() {
    const payloadEl = document.getElementById('cc-analytics-data');
    if (!payloadEl) return;

    let d;
    try {
        d = JSON.parse(payloadEl.textContent);
    } catch {
        return;
    }

    lineChart('chart-registrations', 'Inscriptions', d.labels, d.registrations, '#ff5e6c', 'rgba(255,94,108,0.12)');
    lineChart('chart-matches', 'Matchs', d.labels, d.matches, '#a855f7', 'rgba(168,85,247,0.12)');
    lineChart('chart-revenue', 'Revenus (FCFA)', d.labels, d.revenue, '#22c55e', 'rgba(34,197,94,0.12)');
    donutChart('chart-ufr', d.ufrLabels, d.ufrData);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
