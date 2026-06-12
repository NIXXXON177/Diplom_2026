<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::with('status', 'organizer');

        if ($request->user()->isTenant()) {
            $query->where('organizer_id', $request->user()->id);
        }

        if ($request->has('status_id')) {
            $query->where('status_id', $request->status_id);
        }

        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        $events = $query->latest()->paginate(15);

        return EventResource::collection($events);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'location' => 'nullable|string|max:255',
            'expected_visitors' => 'nullable|integer|min:0',
            'budget' => 'nullable|numeric|min:0',
        ]);

        $event = Event::create([
            'title' => $request->title,
            'description' => $request->description,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'location' => $request->location,
            'expected_visitors' => $request->expected_visitors,
            'budget' => $request->budget,
            'organizer_id' => $request->user()->id,
            'status_id' => 1,
        ]);

        return new EventResource($event->load('status', 'organizer'));
    }

    public function show(Event $event)
    {
        if ($event->organizer_id !== request()->user()->id && !request()->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return new EventResource($event->load('status', 'organizer', 'zoneBookings'));
    }

    public function update(Request $request, Event $event)
    {
        if ($event->organizer_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after:start_date',
            'location' => 'nullable|string|max:255',
            'expected_visitors' => 'nullable|integer|min:0',
            'budget' => 'nullable|numeric|min:0',
            'status_id' => $request->user()->isAdmin() ? 'sometimes|exists:event_statuses,id' : 'prohibited',
        ]);

        $event->update($request->only([
            'title', 'description', 'start_date', 'end_date',
            'location', 'expected_visitors', 'budget', 'status_id'
        ]));

        return new EventResource($event->load('status', 'organizer'));
    }

    public function destroy(Event $event)
    {
        if ($event->organizer_id !== request()->user()->id && !request()->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $event->delete();

        return response()->json(['message' => 'Event deleted successfully'], 200);
    }
}
