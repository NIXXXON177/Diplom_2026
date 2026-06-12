<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScreenBookingResource;
use App\Models\ScreenBooking;
use Illuminate\Http\Request;

class ScreenBookingController extends Controller
{
    public function index(Request $request)
    {
        $query = ScreenBooking::with('screen', 'media', 'tenant');

        if ($request->user()->isTenant()) {
            $query->where('tenant_id', $request->user()->tenant->id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $bookings = $query->latest()->paginate(15);

        return ScreenBookingResource::collection($bookings);
    }

    public function store(Request $request)
    {
        if (!$request->user()->isTenant()) {
            return response()->json(['message' => 'Only tenants can create bookings'], 403);
        }

        $request->validate([
            'screen_id' => 'required|exists:screens,id',
            'media_id' => 'required|exists:videos,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'plays_per_day' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $screen = \App\Models\Screen::findOrFail($request->screen_id);
        $days = \Carbon\Carbon::parse($request->start_date)
            ->diffInDays(\Carbon\Carbon::parse($request->end_date)) + 1;
        $totalPrice = $screen->price_per_day * $days * $request->plays_per_day;

        $nextSort = (int) (ScreenBooking::where('screen_id', $request->screen_id)->max('sort_order')) + 1;

        $booking = ScreenBooking::create([
            'screen_id' => $request->screen_id,
            'media_id' => $request->media_id,
            'tenant_id' => $request->user()->tenant->id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'plays_per_day' => $request->plays_per_day,
            'total_price' => $totalPrice,
            'status' => 'pending',
            'notes' => $request->notes,
            'sort_order' => $nextSort,
        ]);

        return new ScreenBookingResource($booking->load('screen', 'media', 'tenant'));
    }

    public function show(ScreenBooking $screenBooking)
    {
        if ($screenBooking->tenant_id !== request()->user()->tenant?->id && !request()->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return new ScreenBookingResource($screenBooking->load('screen', 'media', 'tenant'));
    }

    public function update(Request $request, ScreenBooking $screenBooking)
    {
        if ($screenBooking->tenant_id !== $request->user()->tenant?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($screenBooking->status !== 'pending') {
            return response()->json(['message' => 'Cannot update non-pending booking'], 400);
        }

        $request->validate([
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after:start_date',
            'plays_per_day' => 'sometimes|required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $data = $request->only(['start_date', 'end_date', 'plays_per_day', 'notes']);

        if (isset($data['start_date']) || isset($data['end_date']) || isset($data['plays_per_day'])) {
            $startDate = $data['start_date'] ?? $screenBooking->start_date;
            $endDate = $data['end_date'] ?? $screenBooking->end_date;
            $playsPerDay = $data['plays_per_day'] ?? $screenBooking->plays_per_day;

            $days = \Carbon\Carbon::parse($startDate)->diffInDays(\Carbon\Carbon::parse($endDate)) + 1;
            $data['total_price'] = $screenBooking->screen->price_per_day * $days * $playsPerDay;
        }

        $screenBooking->update($data);

        return new ScreenBookingResource($screenBooking->load('screen', 'media', 'tenant'));
    }

    public function destroy(ScreenBooking $screenBooking)
    {
        if ($screenBooking->tenant_id !== request()->user()->tenant?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($screenBooking->status !== 'pending') {
            return response()->json(['message' => 'Cannot delete non-pending booking'], 400);
        }

        $screenBooking->delete();

        return response()->json(['message' => 'Booking deleted successfully'], 200);
    }
}
