<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\ScreenBooking;
use App\Models\ZoneBooking;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with('tenant', 'payable');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $payments = $query->latest()->paginate(20);

        $stats = [
            'total' => Payment::count(),
            'pending' => Payment::where('status', 'pending')->count(),
            'completed' => Payment::where('status', 'completed')->count(),
            'failed' => Payment::where('status', 'failed')->count(),
            'total_amount' => Payment::where('status', 'completed')->sum('amount'),
            'pending_amount' => Payment::where('status', 'pending')->sum('amount'),
        ];

        return view('admin.payments.index', compact('payments', 'stats'));
    }

    public function show(Payment $payment)
    {
        $payment->load('tenant', 'payable');
        return view('admin.payments.show', compact('payment'));
    }

    public function updateStatus(Request $request, Payment $payment)
    {
        $request->validate([
            'status' => 'required|in:pending,processing,completed,failed,refunded',
        ]);

        $data = ['status' => $request->status];

        if ($request->status === 'completed' && !$payment->paid_at) {
            $data['paid_at'] = now();
            $data['transaction_id'] = $data['transaction_id'] ?? 'ADMIN-' . time();
        }

        if ($request->status === 'failed') {
            $data['description'] = $request->get('reason', $payment->description);
        }

        $payment->update($data);

        return redirect()->back()->with('success', 'Статус платежа обновлен.');
    }

    public function createForBooking(Request $request)
    {
        $request->validate([
            'type' => 'required|in:screen,zone',
            'booking_id' => 'required|integer',
        ]);

        if ($request->type === 'screen') {
            $booking = ScreenBooking::findOrFail($request->booking_id);
            $payable = $booking;
            $paymentType = 'screen_booking';
        } else {
            $booking = ZoneBooking::findOrFail($request->booking_id);
            $payable = $booking;
            $paymentType = 'zone_booking';
        }

        if ($booking->status !== 'confirmed') {
            return redirect()->back()->with('error', 'Можно создать платеж только для подтвержденных заявок.');
        }

        $existingPayment = Payment::where('payable_type', get_class($payable))
            ->where('payable_id', $payable->id)
            ->where('status', '!=', 'failed')
            ->first();

        if ($existingPayment) {
            return redirect()->back()->with('error', 'Платеж для этой заявки уже существует.');
        }

        $payment = Payment::create([
            'tenant_id' => $booking->tenant_id,
            'payable_type' => get_class($payable),
            'payable_id' => $payable->id,
            'payment_type' => $paymentType,
            'amount' => $booking->total_price,
            'status' => 'pending',
            'description' => "Оплата за {$paymentType} #{$booking->id}",
            'expires_at' => now()->addDays(7),
        ]);

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', 'Платеж создан.');
    }
}
