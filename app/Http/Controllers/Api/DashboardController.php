<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\MediaFile;
use App\Models\Screen;
use App\Models\ScreenBooking;
use App\Models\Tenant;
use App\Models\ZoneBooking;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        }

        if ($user->isTenant()) {
            return $this->tenantDashboard($user);
        }

        return response()->json([
            'message' => 'Unauthorized',
        ], 403);
    }

    private function adminDashboard()
    {
        $stats = [
            'events' => Event::count(),
            'active_events' => Event::where('status_id', 3)->count(),
            'screens' => Screen::where('is_active', true)->count(),
            'tenants' => Tenant::count(),
            'pending_media' => MediaFile::where('status_id', 1)->count(),
            'screen_bookings' => ScreenBooking::count(),
            'zone_bookings' => ZoneBooking::count(),
            'pending_bookings' => ScreenBooking::where('status', 'pending')->count(),
        ];

        $recentMedia = MediaFile::with('tenant', 'status')
            ->latest()
            ->take(5)
            ->get();

        $recentBookings = ScreenBooking::with('screen', 'tenant', 'media')
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'stats' => $stats,
            'recent_media' => $recentMedia,
            'recent_bookings' => $recentBookings,
        ]);
    }

    private function tenantDashboard($user)
    {
        $tenant = $user->tenant;

        if (!$tenant) {
            return response()->json([
                'message' => 'Tenant profile not found',
            ], 404);
        }

        $screenBookings = $tenant->screenBookings()->with('screen', 'media')->latest()->get();
        $zoneBookings = $tenant->zoneBookings()->with('zone', 'event')->latest()->get();

        $adStats = [
            'total' => $screenBookings->count(),
            'pending' => $screenBookings->where('status', 'pending')->count(),
            'confirmed' => $screenBookings->where('status', 'confirmed')->count(),
            'cancelled' => $screenBookings->where('status', 'cancelled')->count(),
        ];

        $eventStats = [
            'total' => $zoneBookings->count(),
            'pending' => $zoneBookings->where('status', 'pending')->count(),
            'confirmed' => $zoneBookings->where('status', 'confirmed')->count(),
            'cancelled' => $zoneBookings->where('status', 'cancelled')->count(),
        ];

        return response()->json([
            'tenant' => $tenant,
            'ad_stats' => $adStats,
            'event_stats' => $eventStats,
            'recent_ad_requests' => $screenBookings->take(5),
            'recent_event_requests' => $zoneBookings->take(5),
        ]);
    }
}
