<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\ScreenBooking;
use App\Models\ZoneBooking;
use App\Models\MediaFile;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->get('q', '');
        $type = $request->get('type', 'all');
        $status = $request->get('status');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $results = [
            'events' => collect(),
            'screen_bookings' => collect(),
            'zone_bookings' => collect(),
            'media' => collect(),
            'tenants' => collect(),
        ];

        if (empty($query) && empty($type) && empty($status) && empty($dateFrom) && empty($dateTo)) {
            return view('admin.search.index', compact('results', 'query', 'type', 'status', 'dateFrom', 'dateTo'));
        }

        if ($type === 'all' || $type === 'events') {
            $eventsQuery = Event::with('status', 'organizer');
            
            if ($query) {
                $eventsQuery->where(function($q) use ($query) {
                    $q->where('title', 'like', "%{$query}%")
                      ->orWhere('description', 'like', "%{$query}%")
                      ->orWhere('location', 'like', "%{$query}%");
                });
            }

            if ($dateFrom) {
                $eventsQuery->where('start_date', '>=', $dateFrom);
            }

            if ($dateTo) {
                $eventsQuery->where('end_date', '<=', $dateTo);
            }

            $results['events'] = $eventsQuery->latest()->limit(20)->get();
        }

        if ($type === 'all' || $type === 'screen_bookings') {
            $screenBookingsQuery = ScreenBooking::with('screen', 'tenant', 'media');
            
            if ($query) {
                $screenBookingsQuery->where(function($q) use ($query) {
                    $q->whereHas('screen', function($sq) use ($query) {
                        $sq->where('name', 'like', "%{$query}%");
                    })->orWhereHas('tenant', function($tq) use ($query) {
                        $tq->where('company_name', 'like', "%{$query}%");
                    })->orWhereHas('media', function($mq) use ($query) {
                        $mq->where('file_name', 'like', "%{$query}%")
                          ->orWhere('original_name', 'like', "%{$query}%");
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
            $zoneBookingsQuery = ZoneBooking::with('zone', 'tenant', 'event');
            
            if ($query) {
                $zoneBookingsQuery->where(function($q) use ($query) {
                    $q->whereHas('zone', function($zq) use ($query) {
                        $zq->where('name', 'like', "%{$query}%");
                    })->orWhereHas('tenant', function($tq) use ($query) {
                        $tq->where('company_name', 'like', "%{$query}%");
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
            $mediaQuery = MediaFile::with('tenant', 'status');
            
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

        if ($type === 'all' || $type === 'tenants') {
            $tenantsQuery = Tenant::with('user');
            
            if ($query) {
                $tenantsQuery->where(function($q) use ($query) {
                    $q->where('company_name', 'like', "%{$query}%")
                      ->orWhere('contact_person', 'like', "%{$query}%")
                      ->orWhere('email', 'like', "%{$query}%")
                      ->orWhere('phone', 'like', "%{$query}%");
                });
            }

            $results['tenants'] = $tenantsQuery->latest()->limit(20)->get();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'results' => [
                    'events' => $results['events']->map(function($event) {
                        return [
                            'id' => $event->id,
                            'title' => $event->title,
                            'description' => Str::limit($event->description, 150),
                            'start_date' => $event->start_date?->format('d.m.Y'),
                            'end_date' => $event->end_date?->format('d.m.Y'),
                            'status' => $event->status->name ?? '—',
                            'url' => route('admin.events.edit', $event),
                        ];
                    }),
                    'screen_bookings' => $results['screen_bookings']->map(function($booking) {
                        return [
                            'id' => $booking->id,
                            'screen_name' => $booking->screen->name ?? '—',
                            'tenant_name' => $booking->tenant->company_name ?? '—',
                            'start_date' => $booking->start_date?->format('d.m.Y'),
                            'end_date' => $booking->end_date?->format('d.m.Y'),
                            'status' => $booking->status,
                            'status_label' => $booking->status === 'confirmed' ? 'Подтверждено' : ($booking->status === 'pending' ? 'Ожидает' : 'Отменено'),
                            'url' => route('admin.screen-bookings.index'),
                        ];
                    }),
                    'zone_bookings' => $results['zone_bookings']->map(function($booking) {
                        return [
                            'id' => $booking->id,
                            'event_title' => $booking->event->title ?? '—',
                            'zone_name' => $booking->zone->name ?? '—',
                            'tenant_name' => $booking->tenant->company_name ?? '—',
                            'start_date' => $booking->start_date?->format('d.m.Y'),
                            'end_date' => $booking->end_date?->format('d.m.Y'),
                            'status' => $booking->status,
                            'status_label' => $booking->status === 'confirmed' ? 'Подтверждено' : ($booking->status === 'pending' ? 'Ожидает' : 'Отменено'),
                            'url' => route('admin.zone-bookings.index'),
                        ];
                    }),
                    'media' => $results['media']->map(function($media) {
                        return [
                            'id' => $media->id,
                            'name' => $media->original_name ?? $media->file_name,
                            'tenant_name' => $media->tenant->company_name ?? '—',
                            'file_size_mb' => $media->file_size_mb,
                            'width_px' => $media->width_px,
                            'height_px' => $media->height_px,
                            'status_name' => $media->status->name ?? '—',
                            'url' => route('admin.media.show', $media),
                        ];
                    }),
                    'tenants' => $results['tenants']->map(function($tenant) {
                        return [
                            'id' => $tenant->id,
                            'company_name' => $tenant->company_name,
                            'contact_person' => $tenant->contact_person ?? '—',
                            'email' => $tenant->email,
                            'phone' => $tenant->phone ?? '—',
                            'url' => route('admin.tenants.index'),
                        ];
                    }),
                ],
            ]);
        }

        return view('admin.search.index', compact('results', 'query', 'type', 'status', 'dateFrom', 'dateTo'));
    }
}
