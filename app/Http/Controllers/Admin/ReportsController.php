<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScreenBooking;
use App\Models\ZoneBooking;
use App\Models\Event;
use App\Models\Tenant;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class ReportsController extends Controller
{
    public function index()
    {
        return view('admin.reports.index');
    }

    public function bookings(Request $request)
    {
        $startDate = $request->get('start_date', now()->subMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());
        $status = $request->get('status');

        $screenBookings = ScreenBooking::with('screen', 'tenant', 'media')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderBy('created_at', 'desc')
            ->get();

        $zoneBookings = ZoneBooking::with('zone', 'tenant', 'event')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderBy('created_at', 'desc')
            ->get();

        $summary = [
            'screen_bookings_count' => $screenBookings->count(),
            'screen_bookings_revenue' => $screenBookings->where('status', 'confirmed')->sum('total_price'),
            'zone_bookings_count' => $zoneBookings->count(),
            'zone_bookings_revenue' => $zoneBookings->where('status', 'confirmed')->sum('total_price'),
            'total_revenue' => $screenBookings->where('status', 'confirmed')->sum('total_price') +
                             $zoneBookings->where('status', 'confirmed')->sum('total_price'),
        ];

        if ($request->get('format') === 'json') {
            return response()->json([
                'screen_bookings' => $screenBookings,
                'zone_bookings' => $zoneBookings,
                'summary' => $summary,
            ]);
        }

        return view('admin.reports.bookings', compact('screenBookings', 'zoneBookings', 'summary', 'startDate', 'endDate'));
    }

    public function financial(Request $request)
    {
        $startDate = $request->get('start_date', now()->subMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $screenRevenuePayments = Payment::where('status', 'completed')
            ->where('payment_type', 'screen_booking')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('DATE(paid_at) as date, SUM(amount) as revenue, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $zoneRevenuePayments = Payment::where('status', 'completed')
            ->where('payment_type', 'zone_booking')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('DATE(paid_at) as date, SUM(amount) as revenue, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $screenRevenueBookings = ScreenBooking::where('status', 'confirmed')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->whereDoesntHave('payments', function($q) {
                $q->where('status', 'completed');
            })
            ->selectRaw('DATE(created_at) as date, SUM(total_price) as revenue, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $zoneRevenueBookings = ZoneBooking::where('status', 'confirmed')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->whereDoesntHave('payments', function($q) {
                $q->where('status', 'completed');
            })
            ->selectRaw('DATE(created_at) as date, SUM(total_price) as revenue, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $screenRevenue = $screenRevenuePayments->concat($screenRevenueBookings)
            ->groupBy('date')
            ->map(function ($items) {
                return (object) [
                    'date' => $items->first()->date,
                    'revenue' => $items->sum('revenue'),
                    'count' => $items->sum('count'),
                ];
            })
            ->values()
            ->sortBy('date');

        $zoneRevenue = $zoneRevenuePayments->concat($zoneRevenueBookings)
            ->groupBy('date')
            ->map(function ($items) {
                return (object) [
                    'date' => $items->first()->date,
                    'revenue' => $items->sum('revenue'),
                    'count' => $items->sum('count'),
                ];
            })
            ->values()
            ->sortBy('date');

        $byTenantPayments = Payment::where('status', 'completed')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->with('tenant')
            ->get()
            ->groupBy('tenant_id');

        $byTenantBookings = Tenant::with(['screenBookings' => function ($q) use ($startDate, $endDate) {
            $q->where('status', 'confirmed')
              ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
              ->whereDoesntHave('payments', function($q) {
                  $q->where('status', 'completed');
              });
        }, 'zoneBookings' => function ($q) use ($startDate, $endDate) {
            $q->where('status', 'confirmed')
              ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
              ->whereDoesntHave('payments', function($q) {
                  $q->where('status', 'completed');
              });
        }])
        ->get()
        ->filter(function ($tenant) {
            return $tenant->screenBookings->isNotEmpty() || $tenant->zoneBookings->isNotEmpty();
        });

        $byTenant = collect()
            ->merge($byTenantPayments->map(function ($payments, $tenantId) {
                $tenant = $payments->first()->tenant;
                if (!$tenant) {
                    return null;
                }
                return [
                    'tenant_id' => $tenantId,
                    'name' => $tenant->company_name,
                    'screen_revenue' => (float) $payments->where('payment_type', 'screen_booking')->sum('amount'),
                    'zone_revenue' => (float) $payments->where('payment_type', 'zone_booking')->sum('amount'),
                    'total_revenue' => (float) $payments->sum('amount'),
                ];
            }))
            ->merge($byTenantBookings->map(function ($tenant) {
                return [
                    'tenant_id' => $tenant->id,
                    'name' => $tenant->company_name,
                    'screen_revenue' => (float) $tenant->screenBookings->sum('total_price'),
                    'zone_revenue' => (float) $tenant->zoneBookings->sum('total_price'),
                    'total_revenue' => (float) ($tenant->screenBookings->sum('total_price') + $tenant->zoneBookings->sum('total_price')),
                ];
            }))
            ->filter()
            ->groupBy('tenant_id')
            ->map(function ($items) {
                return [
                    'name' => $items->first()['name'],
                    'screen_revenue' => $items->sum('screen_revenue'),
                    'zone_revenue' => $items->sum('zone_revenue'),
                    'total_revenue' => $items->sum('total_revenue'),
                ];
            })
            ->sortByDesc('total_revenue')
            ->values();

        $summary = [
            'total_screen_revenue' => (float) ($screenRevenuePayments->sum('revenue') + $screenRevenueBookings->sum('revenue')),
            'total_zone_revenue' => (float) ($zoneRevenuePayments->sum('revenue') + $zoneRevenueBookings->sum('revenue')),
            'total_revenue' => (float) ($screenRevenuePayments->sum('revenue') + $screenRevenueBookings->sum('revenue') + $zoneRevenuePayments->sum('revenue') + $zoneRevenueBookings->sum('revenue')),
            'screen_bookings_count' => $screenRevenuePayments->sum('count') + $screenRevenueBookings->sum('count'),
            'zone_bookings_count' => $zoneRevenuePayments->sum('count') + $zoneRevenueBookings->sum('count'),
        ];

        if ($request->get('format') === 'json') {
            return response()->json([
                'screen_revenue' => $screenRevenue,
                'zone_revenue' => $zoneRevenue,
                'by_tenant' => $byTenant,
                'summary' => $summary,
            ]);
        }

        return view('admin.reports.financial', compact('screenRevenue', 'zoneRevenue', 'byTenant', 'summary', 'startDate', 'endDate'));
    }

    public function events(Request $request)
    {
        $startDate = $request->get('start_date', now()->subMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $events = Event::with('status', 'organizer', 'zoneBookings')
            ->whereBetween('start_date', [$startDate, $endDate])
            ->orderBy('start_date')
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'start_date' => $event->start_date,
                    'end_date' => $event->end_date,
                    'status' => $event->status->name ?? 'Неизвестно',
                    'organizer' => $event->organizer->name ?? 'Неизвестно',
                    'bookings_count' => $event->zoneBookings->count(),
                    'confirmed_bookings' => $event->zoneBookings->where('status', 'confirmed')->count(),
                    'revenue' => $event->zoneBookings->where('status', 'confirmed')->sum('total_price'),
                ];
            });

        $summary = [
            'total_events' => $events->count(),
            'total_bookings' => $events->sum('bookings_count'),
            'total_revenue' => $events->sum('revenue'),
        ];

        if ($request->get('format') === 'json') {
            return response()->json([
                'events' => $events,
                'summary' => $summary,
            ]);
        }

        return view('admin.reports.events', compact('events', 'summary', 'startDate', 'endDate'));
    }

    public function export(Request $request)
    {
        $type = $request->get('type', 'bookings');
        $format = $request->get('format', 'csv');

        if ($format === 'pdf') {
            if (class_exists('\Mpdf\Mpdf')) {
                return match($type) {
                    'bookings' => $this->exportBookings($request, $format),
                    'financial' => $this->exportFinancial($request, $format),
                    'events' => $this->exportEvents($request, $format),
                    default => redirect()->back()->with('error', 'Неверный тип отчета'),
                };
            } else {
                return match($type) {
                    'bookings' => $this->exportBookings($request, 'html'),
                    'financial' => $this->exportFinancial($request, 'html'),
                    'events' => $this->exportEvents($request, 'html'),
                    default => redirect()->back()->with('error', 'Неверный тип отчета'),
                };
            }
        }

        return match($type) {
            'bookings' => $this->exportBookings($request, $format),
            'financial' => $this->exportFinancial($request, $format),
            'events' => $this->exportEvents($request, $format),
            default => redirect()->back()->with('error', 'Неверный тип отчета'),
        };
    }

    private function exportBookings(Request $request, string $format)
    {
        $startDate = $request->get('start_date', now()->subMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());
        $status = $request->get('status');

        $screenBookings = ScreenBooking::with('screen', 'tenant', 'media', 'payments')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderBy('created_at', 'desc')
            ->get();

        $zoneBookings = ZoneBooking::with('zone', 'tenant', 'event', 'payments')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderBy('created_at', 'desc')
            ->get();

        $screenSummary = [
            'Всего заявок' => $screenBookings->count(),
            'Ожидает' => $screenBookings->where('status', 'pending')->count(),
            'Подтверждено' => $screenBookings->where('status', 'confirmed')->count(),
            'Отменено' => $screenBookings->where('status', 'cancelled')->count(),
            'Общая стоимость' => number_format($screenBookings->sum('total_price'), 2, ',', ' ') . ' ₽',
            'Оплачено' => $screenBookings->filter(fn($b) => $b->payments->where('status', 'completed')->isNotEmpty())->count(),
        ];

        $zoneSummary = [
            'Всего заявок' => $zoneBookings->count(),
            'Ожидает' => $zoneBookings->where('status', 'pending')->count(),
            'Подтверждено' => $zoneBookings->where('status', 'confirmed')->count(),
            'Отменено' => $zoneBookings->where('status', 'cancelled')->count(),
            'Общая стоимость' => number_format($zoneBookings->sum('total_price'), 2, ',', ' ') . ' ₽',
            'Оплачено' => $zoneBookings->filter(fn($b) => $b->payments->where('status', 'completed')->isNotEmpty())->count(),
        ];

        if ($format === 'csv') {
            return $this->exportToCsv([
                'Сводка - Заявки на рекламу' => collect($screenSummary)->map(fn($value, $key) => [$key, $value]),
                'Заявки на рекламу' => $screenBookings->map(fn($b) => [
                    'ID' => $b->id,
                    'Экран' => $b->screen->name ?? '—',
                    'Организация' => $b->tenant->company_name ?? '—',
                    'Контактное лицо' => $b->tenant->contact_person ?? '—',
                    'Email' => $b->tenant->email ?? '—',
                    'Телефон' => $b->tenant->phone ?? '—',
                    'Медиафайл' => $b->media->original_name ?? $b->media->file_name ?? '—',
                    'Дата создания' => $b->created_at?->format('d.m.Y H:i') ?? '—',
                    'Дата начала' => $b->start_date?->format('d.m.Y') ?? '—',
                    'Дата окончания' => $b->end_date?->format('d.m.Y') ?? '—',
                    'Количество показов в день' => $b->plays_per_day ?? '—',
                    'Статус' => $this->getStatusLabel($b->status),
                    'Стоимость' => number_format($b->total_price, 2, ',', ' ') . ' ₽',
                    'Оплачено' => $b->payments->where('status', 'completed')->isNotEmpty() ? 'Да' : 'Нет',
                    'Сумма оплаты' => $b->payments->where('status', 'completed')->sum('amount') > 0
                        ? number_format($b->payments->where('status', 'completed')->sum('amount'), 2, ',', ' ') . ' ₽'
                        : '—',
                    'Примечания' => $b->notes ?? '—',
                ]),
                'Сводка - Заявки на события' => collect($zoneSummary)->map(fn($value, $key) => [$key, $value]),
                'Заявки на события' => $zoneBookings->map(fn($b) => [
                    'ID' => $b->id,
                    'Событие' => $b->event->title ?? '—',
                    'Зона' => $b->zone->name ?? '—',
                    'Организация' => $b->tenant->company_name ?? '—',
                    'Контактное лицо' => $b->tenant->contact_person ?? '—',
                    'Email' => $b->tenant->email ?? '—',
                    'Телефон' => $b->tenant->phone ?? '—',
                    'Дата создания' => $b->created_at?->format('d.m.Y H:i') ?? '—',
                    'Дата начала' => $b->start_date?->format('d.m.Y') ?? '—',
                    'Дата окончания' => $b->end_date?->format('d.m.Y') ?? '—',
                    'Статус' => $this->getStatusLabel($b->status),
                    'Стоимость' => number_format($b->total_price, 2, ',', ' ') . ' ₽',
                    'Оплачено' => $b->payments->where('status', 'completed')->isNotEmpty() ? 'Да' : 'Нет',
                    'Сумма оплаты' => $b->payments->where('status', 'completed')->sum('amount') > 0
                        ? number_format($b->payments->where('status', 'completed')->sum('amount'), 2, ',', ' ') . ' ₽'
                        : '—',
                    'Примечания' => $b->notes ?? '—',
                ]),
            ], "bookings_{$startDate}_{$endDate}");
        }

        if ($format === 'pdf') {
            return $this->exportBookingsToPdf($screenBookings, $zoneBookings, $screenSummary, $zoneSummary, $startDate, $endDate);
        }

        if ($format === 'html') {
            return $this->exportBookingsToHtml($screenBookings, $zoneBookings, $screenSummary, $zoneSummary, $startDate, $endDate);
        }

        return redirect()->back()->with('error', 'Формат не поддерживается');
    }

    private function exportFinancial(Request $request, string $format)
    {
        $startDate = $request->get('start_date', now()->subMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $screenRevenuePayments = Payment::where('status', 'completed')
            ->where('payment_type', 'screen_booking')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->with('tenant')
            ->get();

        $zoneRevenuePayments = Payment::where('status', 'completed')
            ->where('payment_type', 'zone_booking')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->with('tenant')
            ->get();

        $screenRevenueBookings = ScreenBooking::where('status', 'confirmed')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->whereDoesntHave('payments', function($q) {
                $q->where('status', 'completed');
            })
            ->with('tenant', 'screen')
            ->get();

        $zoneRevenueBookings = ZoneBooking::where('status', 'confirmed')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->whereDoesntHave('payments', function($q) {
                $q->where('status', 'completed');
            })
            ->with('tenant', 'zone', 'event')
            ->get();

        $totalScreenRevenue = $screenRevenuePayments->sum('amount') + $screenRevenueBookings->sum('total_price');
        $totalZoneRevenue = $zoneRevenuePayments->sum('amount') + $zoneRevenueBookings->sum('total_price');
        $totalRevenue = $totalScreenRevenue + $totalZoneRevenue;

        $summary = [
            'Период' => $startDate . ' - ' . $endDate,
            'Выручка с рекламы (оплачено)' => number_format($screenRevenuePayments->sum('amount'), 2, ',', ' ') . ' ₽',
            'Выручка с рекламы (ожидает оплаты)' => number_format($screenRevenueBookings->sum('total_price'), 2, ',', ' ') . ' ₽',
            'Выручка с событий (оплачено)' => number_format($zoneRevenuePayments->sum('amount'), 2, ',', ' ') . ' ₽',
            'Выручка с событий (ожидает оплаты)' => number_format($zoneRevenueBookings->sum('total_price'), 2, ',', ' ') . ' ₽',
            'Общая выручка (оплачено)' => number_format($screenRevenuePayments->sum('amount') + $zoneRevenuePayments->sum('amount'), 2, ',', ' ') . ' ₽',
            'Общая выручка (ожидает оплаты)' => number_format($screenRevenueBookings->sum('total_price') + $zoneRevenueBookings->sum('total_price'), 2, ',', ' ') . ' ₽',
            'Общая выручка' => number_format($totalRevenue, 2, ',', ' ') . ' ₽',
        ];

        $byTenantData = [];

        foreach ($screenRevenuePayments->groupBy('tenant_id') as $tenantId => $payments) {
            $tenant = $payments->first()->tenant;
            $orgName = $tenant->company_name ?? '—';
            if (!isset($byTenantData[$orgName])) {
                $byTenantData[$orgName] = [
                    'screen_paid' => 0,
                    'screen_pending' => 0,
                    'zone_paid' => 0,
                    'zone_pending' => 0,
                ];
            }
            $byTenantData[$orgName]['screen_paid'] += $payments->sum('amount');
        }

        foreach ($zoneRevenuePayments->groupBy('tenant_id') as $tenantId => $payments) {
            $tenant = $payments->first()->tenant;
            $orgName = $tenant->company_name ?? '—';
            if (!isset($byTenantData[$orgName])) {
                $byTenantData[$orgName] = [
                    'screen_paid' => 0,
                    'screen_pending' => 0,
                    'zone_paid' => 0,
                    'zone_pending' => 0,
                ];
            }
            $byTenantData[$orgName]['zone_paid'] += $payments->sum('amount');
        }

        foreach ($screenRevenueBookings->groupBy('tenant_id') as $tenantId => $bookings) {
            $tenant = $bookings->first()->tenant;
            $orgName = $tenant->company_name ?? '—';
            if (!isset($byTenantData[$orgName])) {
                $byTenantData[$orgName] = [
                    'screen_paid' => 0,
                    'screen_pending' => 0,
                    'zone_paid' => 0,
                    'zone_pending' => 0,
                ];
            }
            $byTenantData[$orgName]['screen_pending'] += $bookings->sum('total_price');
        }

        foreach ($zoneRevenueBookings->groupBy('tenant_id') as $tenantId => $bookings) {
            $tenant = $bookings->first()->tenant;
            $orgName = $tenant->company_name ?? '—';
            if (!isset($byTenantData[$orgName])) {
                $byTenantData[$orgName] = [
                    'screen_paid' => 0,
                    'screen_pending' => 0,
                    'zone_paid' => 0,
                    'zone_pending' => 0,
                ];
            }
            $byTenantData[$orgName]['zone_pending'] += $bookings->sum('total_price');
        }

        $byTenant = collect($byTenantData)
            ->map(function ($data, $orgName) {
                $total = $data['screen_paid'] + $data['screen_pending'] + $data['zone_paid'] + $data['zone_pending'];
                return [
                    'Организация' => $orgName,
                    'Выручка с рекламы (оплачено)' => number_format($data['screen_paid'], 2, ',', ' ') . ' ₽',
                    'Выручка с рекламы (ожидает)' => number_format($data['screen_pending'], 2, ',', ' ') . ' ₽',
                    'Выручка с событий (оплачено)' => number_format($data['zone_paid'], 2, ',', ' ') . ' ₽',
                    'Выручка с событий (ожидает)' => number_format($data['zone_pending'], 2, ',', ' ') . ' ₽',
                    'Общая выручка' => number_format($total, 2, ',', ' ') . ' ₽',
                ];
            })
            ->sortByDesc(fn($item) => floatval(str_replace([' ₽', ' '], '', $item['Общая выручка'])))
            ->values();

        $dailyRevenue = collect()
            ->merge($screenRevenuePayments->groupBy(fn($p) => $p->paid_at?->format('Y-m-d'))->map(fn($payments, $date) => [
                'Дата' => $date ? \Carbon\Carbon::parse($date)->format('d.m.Y') : '—',
                'Тип' => 'Реклама',
                'Статус' => 'Оплачено',
                'Сумма' => number_format($payments->sum('amount'), 2, ',', ' ') . ' ₽',
                'Количество' => $payments->count(),
            ]))
            ->merge($zoneRevenuePayments->groupBy(fn($p) => $p->paid_at?->format('Y-m-d'))->map(fn($payments, $date) => [
                'Дата' => $date ? \Carbon\Carbon::parse($date)->format('d.m.Y') : '—',
                'Тип' => 'События',
                'Статус' => 'Оплачено',
                'Сумма' => number_format($payments->sum('amount'), 2, ',', ' ') . ' ₽',
                'Количество' => $payments->count(),
            ]))
            ->sortBy('Дата')
            ->values();

        if ($format === 'csv') {
            return $this->exportToCsv([
                'Сводка' => collect($summary)->map(fn($value, $key) => [$key, $value]),
                'Выручка по дням' => $dailyRevenue,
                'Выручка по организациям' => $byTenant,
                'Детализация платежей - Реклама' => $screenRevenuePayments->map(fn($p) => [
                    'ID платежа' => $p->id,
                    'Организация' => $p->tenant->company_name ?? '—',
                    'Сумма' => number_format($p->amount, 2, ',', ' ') . ' ₽',
                    'Дата оплаты' => $p->paid_at?->format('d.m.Y H:i') ?? '—',
                    'Метод оплаты' => $p->payment_method ?? '—',
                    'ID транзакции' => $p->transaction_id ?? '—',
                    'Описание' => $p->description ?? '—',
                ]),
                'Детализация платежей - События' => $zoneRevenuePayments->map(fn($p) => [
                    'ID платежа' => $p->id,
                    'Организация' => $p->tenant->company_name ?? '—',
                    'Сумма' => number_format($p->amount, 2, ',', ' ') . ' ₽',
                    'Дата оплаты' => $p->paid_at?->format('d.m.Y H:i') ?? '—',
                    'Метод оплаты' => $p->payment_method ?? '—',
                    'ID транзакции' => $p->transaction_id ?? '—',
                    'Описание' => $p->description ?? '—',
                ]),
            ], "financial_{$startDate}_{$endDate}");
        }

        if ($format === 'pdf') {
            $screenRevenuePaymentsFull = Payment::where('status', 'completed')
                ->where('payment_type', 'screen_booking')
                ->whereNotNull('paid_at')
                ->whereBetween('paid_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->with('tenant')
                ->get();

            $zoneRevenuePaymentsFull = Payment::where('status', 'completed')
                ->where('payment_type', 'zone_booking')
                ->whereNotNull('paid_at')
                ->whereBetween('paid_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->with('tenant')
                ->get();

            $screenRevenueBookingsFull = ScreenBooking::where('status', 'confirmed')
                ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->whereDoesntHave('payments', function($q) {
                    $q->where('status', 'completed');
                })
                ->with('tenant', 'screen')
                ->get();

            $zoneRevenueBookingsFull = ZoneBooking::where('status', 'confirmed')
                ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->whereDoesntHave('payments', function($q) {
                    $q->where('status', 'completed');
                })
                ->with('tenant', 'zone', 'event')
                ->get();

            $pdfSummary = [
                'total_screen_revenue' => number_format($totalScreenRevenue, 2, ',', ' ') . ' ₽',
                'total_zone_revenue' => number_format($totalZoneRevenue, 2, ',', ' ') . ' ₽',
                'total_revenue' => number_format($totalRevenue, 2, ',', ' ') . ' ₽',
                'screen_bookings_count' => $screenRevenuePaymentsFull->count() + $screenRevenueBookingsFull->count(),
                'zone_bookings_count' => $zoneRevenuePaymentsFull->count() + $zoneRevenueBookingsFull->count(),
            ];

            return $this->exportFinancialToPdf($pdfSummary, $dailyRevenue, $byTenant, $screenRevenuePaymentsFull, $zoneRevenuePaymentsFull, $screenRevenueBookingsFull, $zoneRevenueBookingsFull, $startDate, $endDate);
        }

        if ($format === 'html') {
            $htmlSummary = [
                'total_screen_revenue' => number_format($totalScreenRevenue, 2, ',', ' ') . ' ₽',
                'total_zone_revenue' => number_format($totalZoneRevenue, 2, ',', ' ') . ' ₽',
                'total_revenue' => number_format($totalRevenue, 2, ',', ' ') . ' ₽',
                'screen_bookings_count' => $screenRevenuePayments->count() + $screenRevenueBookings->count(),
                'zone_bookings_count' => $zoneRevenuePayments->count() + $zoneRevenueBookings->count(),
            ];
            return $this->exportFinancialToHtml($htmlSummary, $dailyRevenue, $byTenant, $startDate, $endDate);
        }

        return redirect()->back()->with('error', 'Формат не поддерживается');
    }

    private function exportEvents(Request $request, string $format)
    {
        $startDate = $request->get('start_date', now()->subMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $events = Event::with('status', 'organizer', 'zoneBookings.tenant', 'zoneBookings.zone')
            ->whereBetween('start_date', [$startDate, $endDate])
            ->orderBy('start_date')
            ->get();

        $summary = [
            'Период' => $startDate . ' - ' . $endDate,
            'Всего событий' => $events->count(),
            'Всего бронирований' => $events->sum(fn($e) => $e->zoneBookings->count()),
            'Подтверждено бронирований' => $events->sum(fn($e) => $e->zoneBookings->where('status', 'confirmed')->count()),
            'Общая выручка' => number_format($events->sum(fn($e) => $e->zoneBookings->where('status', 'confirmed')->sum('total_price')), 2, ',', ' ') . ' ₽',
        ];

        if ($format === 'csv') {
            return $this->exportToCsv([
                'Сводка' => collect($summary)->map(fn($value, $key) => [$key, $value]),
                'События' => $events->map(fn($e) => [
                    'ID' => $e->id,
                    'Название' => $e->title,
                    'Описание' => $e->description ?? '—',
                    'Место проведения' => $e->location ?? '—',
                    'Дата начала' => $e->start_date?->format('d.m.Y') ?? '—',
                    'Дата окончания' => $e->end_date?->format('d.m.Y') ?? '—',
                    'Статус' => $e->status->name ?? '—',
                    'Организатор' => $e->organizer->name ?? '—',
                    'Email организатора' => $e->organizer->email ?? '—',
                    'Ожидаемое количество посетителей' => $e->expected_visitors ?? '—',
                    'Бюджет' => $e->budget ? number_format($e->budget, 2, ',', ' ') . ' ₽' : '—',
                    'Количество бронирований' => $e->zoneBookings->count(),
                    'Подтверждено бронирований' => $e->zoneBookings->where('status', 'confirmed')->count(),
                    'Выручка' => number_format($e->zoneBookings->where('status', 'confirmed')->sum('total_price'), 2, ',', ' ') . ' ₽',
                ]),
                'Бронирования по событиям' => $events->flatMap(function ($event) {
                    return $event->zoneBookings->map(fn($b) => [
                        'ID бронирования' => $b->id,
                        'Событие' => $event->title,
                        'Зона' => $b->zone->name ?? '—',
                        'Организация' => $b->tenant->company_name ?? '—',
                        'Контактное лицо' => $b->tenant->contact_person ?? '—',
                        'Email' => $b->tenant->email ?? '—',
                        'Телефон' => $b->tenant->phone ?? '—',
                        'Дата начала' => $b->start_date?->format('d.m.Y') ?? '—',
                        'Дата окончания' => $b->end_date?->format('d.m.Y') ?? '—',
                        'Статус' => $this->getStatusLabel($b->status),
                        'Стоимость' => number_format($b->total_price, 2, ',', ' ') . ' ₽',
                        'Оплачено' => $b->payments->where('status', 'completed')->isNotEmpty() ? 'Да' : 'Нет',
                        'Примечания' => $b->notes ?? '—',
                    ]);
                }),
            ], "events_{$startDate}_{$endDate}");
        }

        if ($format === 'pdf') {
            $eventsData = $events->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'start_date' => $event->start_date,
                    'end_date' => $event->end_date,
                    'status' => $event->status->name ?? 'Неизвестно',
                    'organizer' => $event->organizer->name ?? 'Неизвестно',
                    'bookings_count' => $event->zoneBookings->count(),
                    'revenue' => $event->zoneBookings->where('status', 'confirmed')->sum('total_price'),
                ];
            });

            return $this->exportEventsToPdf($eventsData, $summary, $startDate, $endDate);
        }

        if ($format === 'html') {
            $eventsData = $events->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'start_date' => $event->start_date,
                    'end_date' => $event->end_date,
                    'status' => $event->status->name ?? 'Неизвестно',
                    'organizer' => $event->organizer->name ?? 'Неизвестно',
                    'bookings_count' => $event->zoneBookings->count(),
                    'revenue' => $event->zoneBookings->where('status', 'confirmed')->sum('total_price'),
                ];
            });

            return $this->exportEventsToHtml($eventsData, $summary, $startDate, $endDate);
        }

        return redirect()->back()->with('error', 'Формат не поддерживается');
    }

    private function exportToCsv(array $sheets, string $filename)
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ];

        $callback = function () use ($sheets) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ["\xEF\xBB\xBF"]);
            fputcsv($file, [config('app.name').' — ИС АПРТ и коммерческих зон ТРЦ — отчёт']);
            fputcsv($file, ['Дата формирования: ' . now()->format('d.m.Y H:i:s')]);
            fputcsv($file, []);

            foreach ($sheets as $sheetName => $data) {
                fputcsv($file, [str_repeat('=', 50)]);
                fputcsv($file, [$sheetName]);
                fputcsv($file, [str_repeat('=', 50)]);
                fputcsv($file, []);

                if ($data->isNotEmpty()) {
                    $firstRow = $data->first();

                    if (is_array($firstRow) && isset($firstRow[0]) && isset($firstRow[1]) && count($firstRow) === 2) {
                        fputcsv($file, ['Параметр', 'Значение']);
                        foreach ($data as $row) {
                            fputcsv($file, $row);
                        }
                    } else {
                        fputcsv($file, array_keys($firstRow));
                        foreach ($data as $row) {
                            fputcsv($file, array_values($row));
                        }
                    }
                } else {
                    fputcsv($file, ['Нет данных']);
                }

                fputcsv($file, []);
                fputcsv($file, []);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getStatusLabel(string $status): string
    {
        return match($status) {
            'pending' => 'Ожидает рассмотрения',
            'confirmed' => 'Подтверждено',
            'cancelled' => 'Отменено',
            default => $status,
        };
    }

    private function exportBookingsToPdf($screenBookings, $zoneBookings, $screenSummary, $zoneSummary, $startDate, $endDate)
    {
        if (!class_exists('\Mpdf\Mpdf')) {
            return redirect()->back()->with('error', 'Библиотека для PDF не установлена');
        }

        $html = View::make('admin.reports.pdf.bookings', [
            'screenBookings' => $screenBookings,
            'zoneBookings' => $zoneBookings,
            'screenSummary' => $screenSummary,
            'zoneSummary' => $zoneSummary,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'generatedAt' => now(),
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 20,
            'margin_bottom' => 20,
            'tempDir' => storage_path('app/temp'),
        ]);

        $mpdf->WriteHTML($html);
        return response()->streamDownload(function() use ($mpdf) {
            $mpdf->Output();
        }, "bookings_{$startDate}_{$endDate}.pdf", ['Content-Type' => 'application/pdf']);
    }

    private function exportFinancialToPdf($summary, $dailyRevenue, $byTenant, $screenRevenuePayments, $zoneRevenuePayments, $screenRevenueBookings, $zoneRevenueBookings, $startDate, $endDate)
    {
        if (!class_exists('\Mpdf\Mpdf')) {
            return redirect()->back()->with('error', 'Библиотека для PDF не установлена');
        }

        $pdfSummary = [
            'total_screen_revenue' => $summary['total_screen_revenue'],
            'total_zone_revenue' => $summary['total_zone_revenue'],
            'total_revenue' => $summary['total_revenue'],
            'screen_bookings_count' => $summary['screen_bookings_count'],
            'zone_bookings_count' => $summary['zone_bookings_count'],
        ];

        $html = View::make('admin.reports.pdf.financial', [
            'summary' => $pdfSummary,
            'dailyRevenue' => $dailyRevenue,
            'byTenant' => $byTenant,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'generatedAt' => now(),
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 20,
            'margin_bottom' => 20,
            'tempDir' => storage_path('app/temp'),
        ]);

        $mpdf->WriteHTML($html);
        return response()->streamDownload(function() use ($mpdf) {
            $mpdf->Output();
        }, "financial_{$startDate}_{$endDate}.pdf", ['Content-Type' => 'application/pdf']);
    }

    private function exportEventsToPdf($events, $summary, $startDate, $endDate)
    {
        if (!class_exists('\Mpdf\Mpdf')) {
            return redirect()->back()->with('error', 'Библиотека для PDF не установлена');
        }

        $html = View::make('admin.reports.pdf.events', [
            'events' => $events,
            'summary' => $summary,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'generatedAt' => now(),
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 20,
            'margin_bottom' => 20,
            'tempDir' => storage_path('app/temp'),
        ]);

        $mpdf->WriteHTML($html);
        return response()->streamDownload(function() use ($mpdf) {
            $mpdf->Output();
        }, "events_{$startDate}_{$endDate}.pdf", ['Content-Type' => 'application/pdf']);
    }

    private function exportBookingsToHtml($screenBookings, $zoneBookings, $screenSummary, $zoneSummary, $startDate, $endDate)
    {
        $html = View::make('admin.reports.html.bookings', [
            'screenBookings' => $screenBookings,
            'zoneBookings' => $zoneBookings,
            'screenSummary' => $screenSummary,
            'zoneSummary' => $zoneSummary,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'generatedAt' => now(),
        ])->render();

        return response($html)->header('Content-Type', 'text/html; charset=utf-8');
    }

    private function exportFinancialToHtml($summary, $dailyRevenue, $byTenant, $startDate, $endDate)
    {
        $html = View::make('admin.reports.html.financial', [
            'summary' => $summary,
            'dailyRevenue' => $dailyRevenue,
            'byTenant' => $byTenant,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'generatedAt' => now(),
        ])->render();

        return response($html)->header('Content-Type', 'text/html; charset=utf-8');
    }

    private function exportEventsToHtml($events, $summary, $startDate, $endDate)
    {
        $html = View::make('admin.reports.html.events', [
            'events' => $events,
            'summary' => $summary,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'generatedAt' => now(),
        ])->render();

        return response($html)->header('Content-Type', 'text/html; charset=utf-8');
    }
}
