<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index()
    {
        $tenant = auth()->user()->tenant;

        if (!$tenant) {
            return redirect()->route('organization.dashboard')
                ->with('error', 'Профиль организации не найден.');
        }

        $payments = Payment::where('tenant_id', $tenant->id)
            ->with('payable')
            ->latest()
            ->paginate(15);

        $stats = [
            'total' => Payment::where('tenant_id', $tenant->id)->count(),
            'pending' => Payment::where('tenant_id', $tenant->id)->where('status', 'pending')->count(),
            'completed' => Payment::where('tenant_id', $tenant->id)->where('status', 'completed')->count(),
            'total_amount' => Payment::where('tenant_id', $tenant->id)->where('status', 'completed')->sum('amount'),
            'pending_amount' => Payment::where('tenant_id', $tenant->id)->where('status', 'pending')->sum('amount'),
        ];

        return view('organization.payments.index', compact('payments', 'stats'));
    }

    public function show(Payment $payment)
    {
        $tenant = auth()->user()->tenant;

        if ($payment->tenant_id !== $tenant->id) {
            abort(403);
        }

        $payment->load('payable');

        return view('organization.payments.show', compact('payment'));
    }

    public function process(Request $request, Payment $payment)
    {
        $tenant = auth()->user()->tenant;

        if ($payment->tenant_id !== $tenant->id) {
            abort(403);
        }

        if ($payment->status !== 'pending') {
            return redirect()->back()->with('error', 'Платеж уже обработан.');
        }

        $request->validate([
            'payment_method' => 'required|in:card,bank_transfer,other',
        ]);

        $payment->update([
            'status' => 'processing',
            'payment_method' => $request->payment_method,
            'transaction_id' => 'TXN-' . time() . '-' . $payment->id,
        ]);

        return redirect()->back()->with('success', 'Платеж отправлен на обработку. Статус будет обновлен администратором.');
    }

    public function simulate(Request $request, Payment $payment)
    {
        $tenant = auth()->user()->tenant;

        if ($payment->tenant_id !== $tenant->id) {
            abort(403);
        }

        if ($payment->status !== 'pending' && $payment->status !== 'processing') {
            return redirect()->back()->with('error', 'Платеж уже обработан.');
        }

        $payment->markAsCompleted();

        return redirect()->back()->with('success', 'Платеж успешно обработан (симуляция).');
    }
}
