<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Screen;
use App\Models\Zone;
use App\Models\ZoneBooking;
use App\Notifications\BookingStatusChanged;
use Illuminate\Http\Request;

class ZoneBookingController extends Controller
{
    public function index()
    {
        $zones = Zone::query()
            ->where('is_active', true)
            ->withCount('bookings')
            ->orderBy('name')
            ->get()
            ->map(function (Zone $zone) {
                $zone->screens_count = Screen::where('zone_name', $zone->name)->count();
                return $zone;
            });

        $bookings = ZoneBooking::with('zone', 'tenant', 'event')
            ->latest()
            ->paginate(10);

        return view('admin.zone-bookings.index', compact('bookings', 'zones'));
    }

    public function updateStatus(Request $request, ZoneBooking $zoneBooking)
    {
        $rules = [
            'status' => 'required|in:pending,confirmed,cancelled',
        ];

        if ($request->status === 'cancelled') {
            $rules['rejection_reason'] = 'required|string|max:1000';
        }

        $request->validate($rules);

        $data = ['status' => $request->status];

        if ($request->status === 'cancelled') {
            $data['rejection_reason'] = $request->rejection_reason;
        } else {
            $data['rejection_reason'] = null;
        }

        $zoneBooking->update($data);
        $zoneBooking->refresh();

        if ($zoneBooking->tenant && $zoneBooking->tenant->user) {
            $statusLabels = [
                'pending' => 'ожидание',
                'confirmed' => 'подтверждено',
                'cancelled' => 'отклонено'
            ];

            $zoneBooking->tenant->user->notify(
                new BookingStatusChanged(
                    bookingType: 'событие',
                    status: $statusLabels[$request->status],
                    bookingId: $zoneBooking->id,
                    rejectionReason: $data['rejection_reason'] ?? null
                )
            );
        }

        $statusLabels = ['pending' => 'ожидание', 'confirmed' => 'подтверждено', 'cancelled' => 'отклонено'];

        return redirect()->back()->with('success', "Статус бронирования изменён на \"{$statusLabels[$request->status]}\".");
    }
}
