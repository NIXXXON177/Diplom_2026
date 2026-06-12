<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\ScreenBooking;
use App\Models\ZoneBooking;
use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $tenant = auth()->user()->tenant;
        
        if (!$tenant) {
            return redirect()->route('organization.dashboard')
                ->with('error', 'Профиль организации не найден.');
        }

        $query = $request->get('q', '');
        $type = $request->get('type', 'all');
        $status = $request->get('status');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $results = [
            'screen_bookings' => collect(),
            'zone_bookings' => collect(),
            'media' => collect(),
        ];

        if (empty($query) && empty($type) && empty($status) && empty($dateFrom) && empty($dateTo)) {
            return view('organization.search.index', compact('results', 'query', 'type', 'status', 'dateFrom', 'dateTo'));
        }

        if ($type === 'all' || $type === 'screen_bookings') {
            $screenBookingsQuery = ScreenBooking::where('tenant_id', $tenant->id)
                ->with('screen', 'media');
            
            if ($query) {
                $screenBookingsQuery->where(function($q) use ($query) {
                    $q->whereHas('screen', function($sq) use ($query) {
                        $sq->where('name', 'like', "%{$query}%");
                    })->orWhereHas('media', function($mq) use ($query) {
                        $mq->where(function($m) use ($query) {
                            $m->where('file_name', 'like', "%{$query}%")
                              ->orWhere('original_name', 'like', "%{$query}%");
                        });
                    });
                });
            }

            if ($status) {
                $screenBookingsQuery->where('status', $status);
            }

            if ($dateFrom) {
                $screenBookingsQuery->where('start_date', '>=', $dateFrom);
            }

            if ($dateTo) {
                $screenBookingsQuery->where('end_date', '<=', $dateTo);
            }

            $results['screen_bookings'] = $screenBookingsQuery->latest()->limit(20)->get();
        }

        if ($type === 'all' || $type === 'zone_bookings') {
            $zoneBookingsQuery = ZoneBooking::where('tenant_id', $tenant->id)
                ->with('zone', 'event');
            
            if ($query) {
                $zoneBookingsQuery->where(function($q) use ($query) {
                    $q->whereHas('zone', function($zq) use ($query) {
                        $zq->where('name', 'like', "%{$query}%");
                    })->orWhereHas('event', function($eq) use ($query) {
                        $eq->where('title', 'like', "%{$query}%")
                          ->orWhere('description', 'like', "%{$query}%");
                    });
                });
            }

            if ($status) {
                $zoneBookingsQuery->where('status', $status);
            }

            if ($dateFrom) {
                $zoneBookingsQuery->where('start_date', '>=', $dateFrom);
            }

            if ($dateTo) {
                $zoneBookingsQuery->where('end_date', '<=', $dateTo);
            }

            $results['zone_bookings'] = $zoneBookingsQuery->latest()->limit(20)->get();
        }

        if ($type === 'all' || $type === 'media') {
            $mediaQuery = MediaFile::where('tenant_id', $tenant->id)
                ->with('status');
            
            if ($query) {
                $mediaQuery->where(function($q) use ($query) {
                    $q->where('file_name', 'like', "%{$query}%")
                      ->orWhere('original_name', 'like', "%{$query}%");
                });
            }

            if ($status) {
                $mediaQuery->whereHas('status', function($q) use ($status) {
                    $q->where('name', 'like', "%{$status}%");
                });
            }

            $results['media'] = $mediaQuery->latest()->limit(20)->get();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'results' => [
                    'screen_bookings' => $results['screen_bookings']->map(function($booking) {
                        return [
                            'id' => $booking->id,
                            'screen_name' => $booking->screen->name ?? '—',
                            'media_name' => $booking->media->file_name ?? '—',
                            'start_date' => $booking->start_date?->format('d.m.Y'),
                            'end_date' => $booking->end_date?->format('d.m.Y'),
                            'status' => $booking->status,
                            'status_label' => $booking->status === 'confirmed' ? 'Подтверждено' : ($booking->status === 'pending' ? 'Ожидает' : 'Отменено'),
                            'url' => route('organization.ad-requests.show', $booking),
                        ];
                    }),
                    'zone_bookings' => $results['zone_bookings']->map(function($booking) {
                        return [
                            'id' => $booking->id,
                            'event_title' => $booking->event->title ?? '—',
                            'zone_name' => $booking->zone->name ?? '—',
                            'start_date' => $booking->start_date?->format('d.m.Y'),
                            'end_date' => $booking->end_date?->format('d.m.Y'),
                            'status' => $booking->status,
                            'status_label' => $booking->status === 'confirmed' ? 'Подтверждено' : ($booking->status === 'pending' ? 'Ожидает' : 'Отменено'),
                            'url' => route('organization.event-requests.show', $booking),
                        ];
                    }),
                    'media' => $results['media']->map(function($media) {
                        return [
                            'id' => $media->id,
                            'name' => $media->original_name ?? $media->file_name,
                            'file_size_mb' => $media->file_size_mb,
                            'width_px' => $media->width_px,
                            'height_px' => $media->height_px,
                            'status_name' => $media->status->name ?? '—',
                        ];
                    }),
                ],
            ]);
        }

        return view('organization.search.index', compact('results', 'query', 'type', 'status', 'dateFrom', 'dateTo'));
    }
}
