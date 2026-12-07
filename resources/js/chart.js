import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    ArcElement,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js'

Chart.register(BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, DoughnutController, ArcElement, Legend, Tooltip)

// Token colours (docs/architecture/05 §1). Series colours are deliberately few.
const palette = {
    brand: '#0e5e47',
    brandSoft: '#9fcfb9',
    gold: '#b8954a',
    danger: '#c2554a',
    ink: '#1e2326',
    muted: '#5b6368',
    line: '#e3e1da',
}

const indian = new Intl.NumberFormat('en-IN')

/**
 * <div x-data="chart(@js($config))"><canvas x-ref="canvas"></canvas></div>
 *
 * config: { type: 'bar'|'line'|'doughnut', labels: [], datasets: [{label, data, color}], money: bool }
 * The component re-renders when Livewire morphs a new config into the element.
 */
export function registerChart(Alpine) {
    Alpine.data('chart', (config) => ({
        chart: null,

        init() {
            this.render(config)
        },

        destroy() {
            this.chart?.destroy()
        },

        render(cfg) {
            this.chart?.destroy()

            const isDoughnut = cfg.type === 'doughnut'
            const datasets = cfg.datasets.map((ds) => {
                const color = palette[ds.color] || ds.color || palette.brand
                return {
                    label: ds.label,
                    data: ds.data,
                    backgroundColor: isDoughnut ? ds.colors?.map((c) => palette[c] || c) : color,
                    borderColor: isDoughnut ? '#ffffff' : color,
                    borderWidth: isDoughnut ? 2 : cfg.type === 'line' ? 2 : 0,
                    borderRadius: cfg.type === 'bar' ? 4 : 0,
                    maxBarThickness: 28,
                    tension: 0.3,
                    pointRadius: cfg.type === 'line' ? 2 : 0,
                }
            })

            const format = (v) => (cfg.money ? '₹' + indian.format(v) : indian.format(v))

            this.chart = new Chart(this.$refs.canvas, {
                type: cfg.type,
                data: { labels: cfg.labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: cfg.horizontal ? 'y' : 'x',
                    animation: false,
                    plugins: {
                        legend: {
                            display: datasets.length > 1 || isDoughnut,
                            position: 'bottom',
                            labels: { boxWidth: 10, boxHeight: 10, color: palette.muted, font: { family: 'Inter, "Noto Sans Kannada", "Noto Sans Malayalam", sans-serif', size: 12 } },
                        },
                        tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label || ctx.label}: ${format(cfg.horizontal ? ctx.parsed.x : (ctx.parsed.y ?? ctx.parsed))}` } },
                    },
                    scales: isDoughnut
                        ? {}
                        : {
                              x: cfg.horizontal
                                  ? { beginAtZero: true, grid: { color: palette.line }, border: { display: false }, ticks: { color: palette.muted, font: { size: 11 }, callback: (v) => format(v) } }
                                  : { grid: { display: false }, ticks: { color: palette.muted, font: { size: 11 } } },
                              y: cfg.horizontal
                                  ? { grid: { display: false }, ticks: { color: palette.muted, font: { size: 11 } } }
                                  : { beginAtZero: true, grid: { color: palette.line }, border: { display: false }, ticks: { color: palette.muted, font: { size: 11 }, callback: (v) => format(v) } },
                          },
                },
            })
        },
    }))
}
