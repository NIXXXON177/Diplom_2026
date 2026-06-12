<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Финансовый отчёт</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h1 { font-size: 18pt; margin-bottom: 5px; }
        .header p { font-size: 9pt; color: #666; }
        .section { margin-bottom: 25px; page-break-inside: avoid; }
        .section-title { font-size: 14pt; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 8pt; }
        table th { background-color: #f0f0f0; border: 1px solid #ccc; padding: 6px; text-align: left; font-weight: bold; }
        table td { border: 1px solid #ccc; padding: 5px; }
        table tr:nth-child(even) { background-color: #f9f9f9; }
        .summary-table { width: 50%; margin-bottom: 15px; }
        .summary-table td:first-child { font-weight: bold; width: 60%; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { margin-top: 30px; padding-top: 10px; border-top: 1px solid #ccc; font-size: 8pt; color: #666; text-align: center; }
        .highlight { background-color: #fff3cd; font-weight: bold; }
        @page { margin: 2cm; }
    </style>
</head>
<body>
    <div class="header">
        <h1>ТРЦ Европейский</h1>
        <p>Финансовый отчёт</p>
        <p>Период: {{ $startDate }} — {{ $endDate }}</p>
        <p>Дата формирования: {{ $generatedAt->format('d.m.Y H:i:s') }}</p>
    </div>

    <div class="section">
        <div class="section-title">Сводка</div>
        <table class="summary-table">
            <tr>
                <td>Выручка с рекламы</td>
                <td class="text-right">{{ $summary['total_screen_revenue'] ?? '0,00 ₽' }}</td>
            </tr>
            <tr>
                <td>Выручка с событий</td>
                <td class="text-right">{{ $summary['total_zone_revenue'] ?? '0,00 ₽' }}</td>
            </tr>
            <tr class="highlight">
                <td>Общая выручка</td>
                <td class="text-right">{{ $summary['total_revenue'] ?? '0,00 ₽' }}</td>
            </tr>
            <tr>
                <td>Бронирований рекламы</td>
                <td class="text-right">{{ $summary['screen_bookings_count'] ?? 0 }}</td>
            </tr>
            <tr>
                <td>Бронирований событий</td>
                <td class="text-right">{{ $summary['zone_bookings_count'] ?? 0 }}</td>
            </tr>
        </table>
    </div>

    @if($dailyRevenue->isNotEmpty())
    <div class="section">
        <div class="section-title">Выручка по дням</div>
        <table>
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Тип</th>
                    <th>Статус</th>
                    <th class="text-right">Сумма</th>
                    <th class="text-center">Количество</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dailyRevenue as $item)
                <tr>
                    <td>{{ $item['Дата'] }}</td>
                    <td>{{ $item['Тип'] }}</td>
                    <td>{{ $item['Статус'] }}</td>
                    <td class="text-right">{{ $item['Сумма'] }}</td>
                    <td class="text-center">{{ $item['Количество'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($byTenant->isNotEmpty())
    <div class="section">
        <div class="section-title">Выручка по организациям</div>
        <table>
            <thead>
                <tr>
                    <th>Организация</th>
                    <th class="text-right">Реклама (оплачено)</th>
                    <th class="text-right">Реклама (ожидает)</th>
                    <th class="text-right">События (оплачено)</th>
                    <th class="text-right">События (ожидает)</th>
                    <th class="text-right">Общая выручка</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byTenant as $tenant)
                <tr>
                    <td>{{ $tenant['Организация'] }}</td>
                    <td class="text-right">{{ $tenant['Выручка с рекламы (оплачено)'] }}</td>
                    <td class="text-right">{{ $tenant['Выручка с рекламы (ожидает)'] }}</td>
                    <td class="text-right">{{ $tenant['Выручка с событий (оплачено)'] }}</td>
                    <td class="text-right">{{ $tenant['Выручка с событий (ожидает)'] }}</td>
                    <td class="text-right highlight">{{ $tenant['Общая выручка'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="footer">
        <p>Отчёт сформирован автоматически: ИС планирования рекламного трафика и коммерческих зон ТРЦ — {{ config('app.name') }}</p>
    </div>
</body>
</html>
