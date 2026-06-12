<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отчёт по бронированиям</title>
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
        @page { margin: 2cm; }
    </style>
</head>
<body>
    <div class="header">
        <h1>ТРЦ Европейский</h1>
        <p>Отчёт по бронированиям</p>
        <p>Период: {{ $startDate }} — {{ $endDate }}</p>
        <p>Дата формирования: {{ $generatedAt->format('d.m.Y H:i:s') }}</p>
    </div>

    <div class="section">
        <div class="section-title">Сводка - Заявки на рекламу</div>
        <table class="summary-table">
            @foreach($screenSummary as $key => $value)
            <tr>
                <td>{{ $key }}</td>
                <td class="text-right">{{ $value }}</td>
            </tr>
            @endforeach
        </table>
    </div>

    @if($screenBookings->isNotEmpty())
    <div class="section">
        <div class="section-title">Заявки на рекламу ({{ $screenBookings->count() }})</div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Экран</th>
                    <th>Организация</th>
                    <th>Дата начала</th>
                    <th>Дата окончания</th>
                    <th>Статус</th>
                    <th class="text-right">Стоимость</th>
                    <th>Оплачено</th>
                </tr>
            </thead>
            <tbody>
                @foreach($screenBookings as $booking)
                <tr>
                    <td>{{ $booking->id }}</td>
                    <td>{{ $booking->screen->name ?? '—' }}</td>
                    <td>{{ $booking->tenant->company_name ?? '—' }}</td>
                    <td>{{ $booking->start_date?->format('d.m.Y') ?? '—' }}</td>
                    <td>{{ $booking->end_date?->format('d.m.Y') ?? '—' }}</td>
                    <td>@php
                        $rawStatus = is_object($booking->status) ? ($booking->status->name ?? '—') : ($booking->status ?? '—');
                        $statusLabel = match($rawStatus) {
                            'pending' => 'Ожидает рассмотрения',
                            'confirmed' => 'Подтверждено',
                            'cancelled' => 'Отменено',
                            default => $rawStatus,
                        };
                    @endphp{{ $statusLabel }}</td>
                    <td class="text-right">{{ number_format($booking->total_price, 2, ',', ' ') }} ₽</td>
                    <td class="text-center">{{ $booking->payments->where('status', 'completed')->isNotEmpty() ? 'Да' : 'Нет' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="section">
        <div class="section-title">Сводка - Заявки на события</div>
        <table class="summary-table">
            @foreach($zoneSummary as $key => $value)
            <tr>
                <td>{{ $key }}</td>
                <td class="text-right">{{ $value }}</td>
            </tr>
            @endforeach
        </table>
    </div>

    @if($zoneBookings->isNotEmpty())
    <div class="section">
        <div class="section-title">Заявки на события ({{ $zoneBookings->count() }})</div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Событие</th>
                    <th>Зона</th>
                    <th>Организация</th>
                    <th>Дата начала</th>
                    <th>Дата окончания</th>
                    <th>Статус</th>
                    <th class="text-right">Стоимость</th>
                    <th>Оплачено</th>
                </tr>
            </thead>
            <tbody>
                @foreach($zoneBookings as $booking)
                <tr>
                    <td>{{ $booking->id }}</td>
                    <td>{{ $booking->event->title ?? '—' }}</td>
                    <td>{{ $booking->zone->name ?? '—' }}</td>
                    <td>{{ $booking->tenant->company_name ?? '—' }}</td>
                    <td>{{ $booking->start_date?->format('d.m.Y') ?? '—' }}</td>
                    <td>{{ $booking->end_date?->format('d.m.Y') ?? '—' }}</td>
                    <td>@php
                        $rawStatus = is_object($booking->status) ? ($booking->status->name ?? '—') : ($booking->status ?? '—');
                        $statusLabel = match($rawStatus) {
                            'pending' => 'Ожидает рассмотрения',
                            'confirmed' => 'Подтверждено',
                            'cancelled' => 'Отменено',
                            default => $rawStatus,
                        };
                    @endphp{{ $statusLabel }}</td>
                    <td class="text-right">{{ number_format($booking->total_price, 2, ',', ' ') }} ₽</td>
                    <td class="text-center">{{ $booking->payments->where('status', 'completed')->isNotEmpty() ? 'Да' : 'Нет' }}</td>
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
