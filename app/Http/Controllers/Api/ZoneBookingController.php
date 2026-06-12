<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ZoneBookingResource;
use App\Models\ZoneBooking;
use Illuminate\Http\Request;

class ZoneBookingController extends Controller
{
    public function index(Request $request)
    {
        $query = ZoneBooking::with('zone', 'event', 'tenant');

        if ($request->user()->isTenant()) {
            $query->where('tenant_id', $request->user()->tenant->id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $bookings = $query->latest()->paginate(15);

        return ZoneBookingResource::collection($bookings);
    }

    public function store(Request $request)
    {
        if (!$request->user()->isTenant()) {
            return response()->json(['message' => 'Only tenants can create bookings'], 403);
        }

        $request->validate([
            'zone_id' => 'required|exists:zones,id',
            'event_id' => 'required|exists:events,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'notes' => 'nullable|string',
        ]);

        $zone = \App\Models\Zone::findOrFail($request->zone_id);
        $days = \Carbon\Carbon::parse($request->start_date)
            ->diffInDays(\Carbon\Carbon::parse($request->end_date)) + 1;
        $totalPrice = $zone->price_per_day * $days;

        $booking = ZoneBooking::create([
            'zone_id' => $request->zone_id,
            'event_id' => $request->event_id,
            'tenant_id' => $request->user()->tenant->id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'total_price' => $totalPrice,
            'status' => 'pending',
            'notes' => $request->notes,
        ]);

        return new ZoneBookingResource($booking->load('zone', 'event', 'tenant'));
    }

    public function show(ZoneBooking $zoneBooking)
    {
        if ($zoneBooking->tenant_id !== request()->user()->tenant?->id && !request()->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return new ZoneBookingResource($zoneBooking->load('zone', 'event', 'tenant'));
    }

    public function update(Request $request, ZoneBooking $zoneBooking)
    {
        if ($zoneBooking->tenant_id !== $request->user()->tenant?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($zoneBooking->status !== 'pending') {
            return response()->json(['message' => 'Cannot update non-pending booking'], 400);
        }

        $request->validate([
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after:start_date',
            'notes' => 'nullable|string',
        ]);

        $data = $request->only(['start_date', 'end_date', 'notes']);

        if (isset($data['start_date']) || isset($data['end_date'])) {
            $startDate = $data['start_date'] ?? $zoneBooking->start_date;
            $endDate = $data['end_date'] ?? $zoneBooking->end_date;

            $days = \Carbon\Carbon::parse($startDate)->diffInDays(\Carbon\Carbon::parse($endDate)) + 1;
            $data['total_price'] = $zoneBooking->zone->price_per_day * $days;
        }

        $zoneBooking->update($data);

        return new ZoneBookingResource($zoneBooking->load('zone', 'event', 'tenant'));
    }

    public function destroy(ZoneBooking $zoneBooking)
    {
        if ($zoneBooking->tenant_id !== request()->user()->tenant?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($zoneBooking->status !== 'pending') {
            return response()->json(['message' => 'Cannot delete non-pending booking'], 400);
        }

        $zoneBooking->delete();

        return response()->json(['message' => 'Booking deleted successfully'], 200);
    }
}
