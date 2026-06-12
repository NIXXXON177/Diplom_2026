<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\ScreenBooking;
use App\Models\ZoneBooking;
use App\Models\MediaFile;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        return view('admin.analytics.index');
    }

    public function bookings(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $this->getStartDate($period);
        
        $screenBookings = ScreenBooking::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, status')
            ->groupBy('date', 'status')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'count' => (int) $item->count,
                    'status' => $item->status,
                ];
            });

        $zoneBookings = ZoneBooking::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, status')
            ->groupBy('date', 'status')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'count' => (int) $item->count,
                    'status' => $item->status,
                ];
            });

        $screenByStatus = ScreenBooking::where('created_at', '>=', $startDate)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $zoneByStatus = ZoneBooking::where('created_at', '>=', $startDate)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return response()->json([
            'screen_bookings' => $screenBookings,
            'zone_bookings' => $zoneBookings,
            'screen_by_status' => $screenByStatus,
            'zone_by_status' => $zoneByStatus,
        ]);
    }

    public function revenue(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $this->getStartDate($period);

        $screenRevenue = ScreenBooking::where('created_at', '>=', $startDate)
            ->where('status', 'confirmed')
            ->selectRaw('DATE(created_at) as date, SUM(total_price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'revenue' => (float) $item->revenue,
                ];
            });

        $zoneRevenue = ZoneBooking::where('created_at', '>=', $startDate)
            ->where('status', 'confirmed')
            ->selectRaw('DATE(created_at) as date, SUM(total_price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'revenue' => (float) $item->revenue,
                ];
            });

        $totalScreenRevenue = ScreenBooking::where('created_at', '>=', $startDate)
            ->where('status', 'confirmed')
            ->sum('total_price');

        $totalZoneRevenue = ZoneBooking::where('created_at', '>=', $startDate)
            ->where('status', 'confirmed')
            ->sum('total_price');

        return response()->json([
            'screen_revenue' => $screenRevenue,
            'zone_revenue' => $zoneRevenue,
            'total_screen_revenue' => $totalScreenRevenue,
            'total_zone_revenue' => $totalZoneRevenue,
            'total_revenue' => $totalScreenRevenue + $totalZoneRevenue,
        ]);
    }

    public function screens(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $this->getStartDate($period);

        $screenUsage = ScreenBooking::where('created_at', '>=', $startDate)
            ->where('status', 'confirmed')
            ->with('screen')
            ->get()
            ->groupBy('screen_id')
            ->map(function ($bookings) {
                return [
                    'screen_name' => $bookings->first()->screen->name ?? 'Неизвестно',
                    'bookings_count' => $bookings->count(),
                    'total_revenue' => $bookings->sum('total_price'),
                    'total_days' => $bookings->sum(function ($booking) {
                        return $booking->start_date->diffInDays($booking->end_date) + 1;
                    }),
                ];
            })
            ->sortByDesc('bookings_count')
            ->values();

        return response()->json([
            'screen_usage' => $screenUsage,
        ]);
    }

    public function tenants(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $this->getStartDate($period);

        $tenantStats = Tenant::with(['screenBookings' => function ($query) use ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }, 'zoneBookings' => function ($query) use ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }])
        ->get()
        ->map(function ($tenant) {
            $screenBookings = $tenant->screenBookings;
            $zoneBookings = $tenant->zoneBookings;

            return [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'screen_bookings_count' => $screenBookings->count(),
                'screen_bookings_revenue' => $screenBookings->where('status', 'confirmed')->sum('total_price'),
                'zone_bookings_count' => $zoneBookings->count(),
                'zone_bookings_revenue' => $zoneBookings->where('status', 'confirmed')->sum('total_price'),
                'total_revenue' => $screenBookings->where('status', 'confirmed')->sum('total_price') +
                                 $zoneBookings->where('status', 'confirmed')->sum('total_price'),
            ];
        })
        ->sortByDesc('total_revenue')
        ->values();

        return response()->json([
            'tenant_stats' => $tenantStats,
        ]);
    }

    public function media(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $this->getStartDate($period);

        $mediaByStatus = MediaFile::where('created_at', '>=', $startDate)
            ->selectRaw('status_id, COUNT(*) as count')
            ->groupBy('status_id')
            ->with('status')
            ->get()
            ->map(function ($item) {
                return [
                    'status' => $item->status->name ?? 'Неизвестно',
                    'count' => $item->count,
                ];
            });

        $mediaByDate = MediaFile::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'count' => (int) $item->count,
                ];
            });

        return response()->json([
            'media_by_status' => $mediaByStatus,
            'media_by_date' => $mediaByDate,
        ]);
    }

    private function getStartDate(string $period): string
    {
        return match($period) {
            'week' => now()->subWeek()->toDateString(),
            'month' => now()->subMonth()->toDateString(),
            'quarter' => now()->subQuarter()->toDateString(),
            'year' => now()->subYear()->toDateString(),
            default => now()->subMonth()->toDateString(),
        };
    }
}
