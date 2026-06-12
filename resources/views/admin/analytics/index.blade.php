@extends('layouts.admin')
@section('page-title', 'Аналитика')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-text-primary">Аналитика</h1>
        <select id="period-select" class="px-4 py-2 border border-surface-border rounded-lg bg-card text-text-primary">
            <option value="week">Неделя</option>
            <option value="month" selected>Месяц</option>
            <option value="quarter">Квартал</option>
            <option value="year">Год</option>
        </select>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-card rounded-xl border border-surface-border p-6">
            <h2 class="text-lg font-semibold text-text-primary mb-4">Заявки по статусам</h2>
            <div class="relative" style="height: 300px;">
                <canvas id="bookings-status-chart"></canvas>
            </div>
        </div>

        <div class="bg-card rounded-xl border border-surface-border p-6">
            <h2 class="text-lg font-semibold text-text-primary mb-4">Динамика заявок</h2>
            <div class="relative" style="height: 300px;">
                <canvas id="bookings-timeline-chart"></canvas>
            </div>
        </div>

        <div class="bg-card rounded-xl border border-surface-border p-6">
            <h2 class="text-lg font-semibold text-text-primary mb-4">Выручка по дням</h2>
            <div class="relative" style="height: 300px;">
                <canvas id="revenue-chart"></canvas>
            </div>
        </div>

        <div class="bg-card rounded-xl border border-surface-border p-6">
            <h2 class="text-lg font-semibold text-text-primary mb-4">Использование экранов</h2>
            <div class="relative" style="height: 300px;">
                <canvas id="screens-usage-chart"></canvas>
            </div>
        </div>
    </div>

    <div class="bg-card rounded-xl border border-surface-border p-6">
        <h2 class="text-lg font-semibold text-text-primary mb-4">Статистика по организациям</h2>
        <div class="overflow-x-auto">
            <table class="w-full" id="tenants-table">
                <thead>
                    <tr class="border-b border-surface-border">
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Организация</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Заявки на рекламу</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Заявки на события</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Выручка</th>
                    </tr>
                </thead>
                <tbody id="tenants-tbody">
                    <tr>
                        <td colspan="4" class="text-center py-8 text-text-secondary">Загрузка...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const periodSelect = document.getElementById('period-select');
let bookingsStatusChart, bookingsTimelineChart, revenueChart, screensUsageChart;

async function loadAnalytics(period = 'month') {
    try {
        const [bookingsData, revenueData, screensData, tenantsData] = await Promise.all([
            fetch(`{{ route('admin.analytics.bookings') }}?period=${period}`).then(r => r.json()),
            fetch(`{{ route('admin.analytics.revenue') }}?period=${period}`).then(r => r.json()),
            fetch(`{{ route('admin.analytics.screens') }}?period=${period}`).then(r => r.json()),
            fetch(`{{ route('admin.analytics.tenants') }}?period=${period}`).then(r => r.json()),
        ]);

        updateBookingsStatusChart(bookingsData);
        updateBookingsTimelineChart(bookingsData);
        updateRevenueChart(revenueData);
        updateScreensChart(screensData);
        updateTenantsTable(tenantsData);
    } catch (error) {
        console.error('Ошибка загрузки аналитики:', error);
    }
}

function updateBookingsStatusChart(data) {
    const canvas = document.getElementById('bookings-status-chart');
    const ctx = canvas.getContext('2d');
    
    if (bookingsStatusChart) {
        bookingsStatusChart.destroy();
    }

    const screenStatuses = data.screen_by_status || {};
    const zoneStatuses = data.zone_by_status || {};

    bookingsStatusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Подтверждено', 'Ожидание', 'Отклонено'],
            datasets: [{
                label: 'Заявки на рекламу',
                data: [
                    screenStatuses.confirmed || 0,
                    screenStatuses.pending || 0,
                    screenStatuses.cancelled || 0,
                ],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
            },
        },
    });
}

function updateBookingsTimelineChart(data) {
    const canvas = document.getElementById('bookings-timeline-chart');
    const ctx = canvas.getContext('2d');
    
    if (bookingsTimelineChart) {
        bookingsTimelineChart.destroy();
    }

    const screenBookings = data.screen_bookings || [];
    const zoneBookings = data.zone_bookings || [];

    const dates = [...new Set([
        ...screenBookings.map(b => b.date),
        ...zoneBookings.map(b => b.date),
    ])].sort();

    bookingsTimelineChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [
                {
                    label: 'Заявки на рекламу',
                    data: dates.map(date => 
                        screenBookings.filter(b => b.date === date).reduce((sum, b) => sum + b.count, 0)
                    ),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                },
                {
                    label: 'Заявки на события',
                    data: dates.map(date => 
                        zoneBookings.filter(b => b.date === date).reduce((sum, b) => sum + b.count, 0)
                    ),
                    borderColor: '#8b5cf6',
                    backgroundColor: 'rgba(139, 92, 246, 0.1)',
                    tension: 0.4,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                    },
                },
            },
        },
    });
}

function updateRevenueChart(data) {
    const canvas = document.getElementById('revenue-chart');
    const ctx = canvas.getContext('2d');
    
    if (revenueChart) {
        revenueChart.destroy();
    }

    const screenRevenue = data.screen_revenue || [];
    const zoneRevenue = data.zone_revenue || [];

    const dates = [...new Set([
        ...screenRevenue.map(r => r.date),
        ...zoneRevenue.map(r => r.date),
    ])].sort();

    revenueChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: dates,
            datasets: [
                {
                    label: 'Выручка с рекламы',
                    data: dates.map(date => {
                        const item = screenRevenue.find(r => r.date === date);
                        return item ? parseFloat(item.revenue) : 0;
                    }),
                    backgroundColor: '#3b82f6',
                },
                {
                    label: 'Выручка с событий',
                    data: dates.map(date => {
                        const item = zoneRevenue.find(r => r.date === date);
                        return item ? parseFloat(item.revenue) : 0;
                    }),
                    backgroundColor: '#8b5cf6',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + new Intl.NumberFormat('ru-RU', {
                                style: 'currency',
                                currency: 'RUB',
                            }).format(context.parsed.y);
                        },
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return new Intl.NumberFormat('ru-RU', {
                                style: 'currency',
                                currency: 'RUB',
                                maximumFractionDigits: 0,
                            }).format(value);
                        },
                    },
                },
            },
        },
    });
}

function updateScreensChart(data) {
    const canvas = document.getElementById('screens-usage-chart');
    const ctx = canvas.getContext('2d');
    
    if (screensUsageChart) {
        screensUsageChart.destroy();
    }

    const screenUsage = data.screen_usage || [];
    const topScreens = screenUsage.slice(0, 10);

    screensUsageChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: topScreens.map(s => s.screen_name),
            datasets: [{
                label: 'Количество бронирований',
                data: topScreens.map(s => s.bookings_count),
                backgroundColor: '#10b981',
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false,
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                    },
                },
            },
        },
    });
}

function updateTenantsTable(data) {
    const tbody = document.getElementById('tenants-tbody');
    const tenants = data.tenant_stats || [];

    if (tenants.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center py-8 text-text-secondary">Нет данных</td></tr>';
        return;
    }

    tbody.innerHTML = tenants.map(tenant => `
        <tr class="border-b border-surface-border hover:bg-surface-lighter">
            <td class="py-3 px-4 text-text-primary">${tenant.name}</td>
            <td class="py-3 px-4 text-right text-text-primary">${tenant.screen_bookings_count}</td>
            <td class="py-3 px-4 text-right text-text-primary">${tenant.zone_bookings_count}</td>
            <td class="py-3 px-4 text-right font-semibold text-text-primary">
                ${new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB' }).format(tenant.total_revenue)}
            </td>
        </tr>
    `).join('');
}

periodSelect.addEventListener('change', (e) => {
    loadAnalytics(e.target.value);
});

loadAnalytics('month');
</script>
@endsection
