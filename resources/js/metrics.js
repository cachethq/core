import Chart from 'chart.js/auto'
import 'chartjs-adapter-moment'

Chart.defaults.color = '#fff'

const now = new Date()
const previousHour = new Date(now - 60 * 60 * 1000)
const previous24Hours = new Date(now - 24 * 60 * 60 * 1000)
const previous7Days = new Date(now - 7 * 24 * 60 * 60 * 1000)
const previous30Days = new Date(now - 30 * 24 * 60 * 60 * 1000)

function getCssVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim()
}

function isDarkMode() {
    return document.documentElement.classList.contains('dark') || (window.matchMedia('(prefers-color-scheme: dark)').matches && !document.documentElement.classList.contains('light'))
}

function getFontColor() {
    if (isDarkMode()) {
        return `rgba(${getCssVar('--gray-100')}, 1)`
    }

    return `rgba(${getCssVar('--gray-800')}, 1)`
}

function withAlpha(color, alpha) {
    return color.replace(/\)\s*$/, ` / ${alpha})`)
}

function getThemeColors() {
    const fontColor = getFontColor()
    const accent = getCssVar('--accent')
    const isDark = isDarkMode()
    const gridColor = isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(0, 0, 0, 0.05)'
    const mutedColor = isDark ? 'rgba(161, 161, 170, 1)' : 'rgba(113, 113, 122, 1)'

    return {
        fontColor,
        mutedColor,
        gridColor,
        fillColor: withAlpha(accent, 0.12),
        borderColor: accent,
    }
}

// Canvas tooltips use the same colors as the public HTML tooltips.
function getTooltipColors() {
    const color = getCssVar('--status-tooltip-fg')

    return { backgroundColor: getCssVar('--status-tooltip-bg'), titleColor: color, bodyColor: color }
}

function getTimeUnit(period, metricView) {
    if (period === metricView.last_hour) return 'minute'
    if (period === metricView.today) return 'hour'
    if (period === metricView.week) return 'week'
    if (period === metricView.month) return 'month'

    return 'day'
}

window.cachetMetricChart = function () {
    const metricPoints = this.metric.metric_points.map((point) => ({
        x: new Date(point.x),
        y: point.y,
    }))

    this.points[0] = metricPoints.filter((point) => point.x >= previousHour)
    this.points[1] = metricPoints.filter((point) => point.x >= previous24Hours)
    this.points[2] = metricPoints.filter((point) => point.x >= previous7Days)
    this.points[3] = metricPoints.filter((point) => point.x >= previous30Days)

    let themeColors = getThemeColors()
    const chart = new Chart(this.$refs.canvas, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: this.metric.suffix,
                    data: this.points[this.period],
                    fill: true,
                    backgroundColor: themeColors.fillColor,
                    borderColor: themeColors.borderColor,
                    borderWidth: 2,
                    tension: 0.35,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: themeColors.borderColor,
                    pointHoverBorderColor: '#fff',
                    pointHoverBorderWidth: 2,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...getTooltipColors(),
                    padding: { x: 8, y: 4 },
                    cornerRadius: 6,
                    displayColors: false,
                    titleFont: { weight: '500', size: 12 },
                    bodyFont: { weight: '500', size: 12 },
                },
            },
            scales: {
                x: {
                    type: 'timeseries',
                    border: { display: false },
                    grid: { display: false },
                    ticks: { color: themeColors.mutedColor, font: { size: 11 }, maxRotation: 0, autoSkipPadding: 16 },
                },
                y: {
                    border: { display: false },
                    grid: { color: themeColors.gridColor, drawTicks: false },
                    ticks: { color: themeColors.mutedColor, font: { size: 11 }, padding: 8, maxTicksLimit: 5 },
                },
            },
        },
    })

    this.$watch('period', () => {
        chart.data.datasets[0].data = this.points[this.period]
        chart.options.scales.x.time.unit = getTimeUnit(this.period, this.metricView)
        chart.update()
    })

    const refreshThemeColors = () => {
        themeColors = getThemeColors()
        chart.data.datasets[0].backgroundColor = themeColors.fillColor
        chart.data.datasets[0].borderColor = themeColors.borderColor
        chart.data.datasets[0].pointHoverBackgroundColor = themeColors.borderColor
        chart.options.scales.x.ticks.color = themeColors.mutedColor
        chart.options.scales.y.ticks.color = themeColors.mutedColor
        chart.options.scales.y.grid.color = themeColors.gridColor
        Object.assign(chart.options.plugins.tooltip, getTooltipColors())
        chart.update()
    }

    window.addEventListener('theme-changed', refreshThemeColors)
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', refreshThemeColors)
}
