<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Плейлист — {{ $screen->name }}</title>
    <style>
        body { font-family: system-ui, sans-serif; padding: 1.5rem; color: #1e293b; }
        h1 { font-size: 1.25rem; margin-bottom: 0.25rem; }
        .meta { font-size: 0.875rem; color: #64748b; margin-bottom: 1.5rem; }
        table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        th, td { border: 1px solid #cbd5e1; padding: 0.5rem 0.5rem; text-align: left; }
        th { background: #f1f5f9; }
        .check { width: 2rem; text-align: center; }
        @media print {
            body { padding: 0; }
            a { display: none; }
        }
    </style>
</head>
<body>
    <h1>Плейлист экрана: {{ $screen->name }}</h1>
    <p class="meta">Дата выгрузки: {{ now()->format('d.m.Y H:i') }} · Экран: {{ $screen->location ?? '—' }}</p>

    <p style="margin-bottom: 1rem;"><a href="javascript:window.print()">Печать</a></p>

    <table>
        <thead>
            <tr>
                <th class="check">✓</th>
                <th>#</th>
                <th>Название ролика</th>
                <th>Длит., сек</th>
                <th>Показов / день</th>
                <th>Период</th>
                <th>Всего показов</th>
            </tr>
        </thead>
        <tbody>
            @foreach($screen->bookings as $idx => $item)
                @php
                    $secPerDay = $airtime->secondsPerDayForBooking($item);
                    $days = $airtime->inclusiveDayCount($item);
                    $plays = max(1, (int)($item->plays_per_day ?? 1));
                @endphp
                <tr>
                    <td class="check"></td>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->media->original_name ?? $item->media->file_name ?? '—' }}</td>
                    <td>{{ $item->media->duration_sec ?? 0 }}</td>
                    <td>{{ $plays }}</td>
                    <td>{{ $item->start_date?->format('d.m.Y') }} — {{ $item->end_date?->format('d.m.Y') }}</td>
                    <td>{{ $plays * $days }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($screen->bookings->isEmpty())
        <p>Записей нет.</p>
    @endif
</body>
</html>
