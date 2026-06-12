<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScreenBooking;
use App\Notifications\BookingStatusChanged;
use Illuminate\Http\Request;

class ScreenBookingController extends Controller
{
    public function index(Request $request)
    {
        $query = ScreenBooking::with('screen', 'media', 'tenant', 'payments');

        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('screen', function($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('tenant', function($tq) use ($search) {
                    $tq->where('company_name', 'like', "%{$search}%")
                       ->orWhere('contact_person', 'like', "%{$search}%");
                })
                ->orWhereHas('media', function($mq) use ($search) {
                    $mq->where('file_name', 'like', "%{$search}%")
                       ->orWhere('original_name', 'like', "%{$search}%");
                });
            });
        }

        $bookings = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => ScreenBooking::count(),
            'pending' => ScreenBooking::where('status', 'pending')->count(),
            'confirmed' => ScreenBooking::where('status', 'confirmed')->count(),
            'cancelled' => ScreenBooking::where('status', 'cancelled')->count(),
            'total_revenue' => ScreenBooking::where('status', 'confirmed')->sum('total_price'),
        ];

        return view('admin.screen-bookings.index', compact('bookings', 'stats'));
    }

    public function updateStatus(Request $request, ScreenBooking $screenBooking)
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

        $screenBooking->update($data);

        if ($screenBooking->tenant && $screenBooking->tenant->user) {
            $statusLabels = [
                'pending' => 'ожидание',
                'confirmed' => 'подтверждено',
                'cancelled' => 'отклонено'
            ];

            $screenBooking->tenant->user->notify(
                new BookingStatusChanged(
                    bookingType: 'рекламу',
                    status: $statusLabels[$request->status],
                    bookingId: $screenBooking->id,
                    rejectionReason: $data['rejection_reason'] ?? null
                )
            );
        }

        $statusLabels = ['pending' => 'ожидание', 'confirmed' => 'подтверждено', 'cancelled' => 'отклонено'];

        return redirect()->back()->with('success', "Статус бронирования изменён на \"{$statusLabels[$request->status]}\".");
    }
}
