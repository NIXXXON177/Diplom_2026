<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $request->user()->tenant;

        if (!$tenant) {
            return response()->json(['message' => 'Профиль организации не найден.'], 404);
        }

        $query = Payment::where('tenant_id', $tenant->id)
            ->with('payable');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $payments = $query->latest()->paginate(15);

        return PaymentResource::collection($payments);
    }

    public function show(Request $request, Payment $payment)
    {
        $tenant = $request->user()->tenant;

        if ($payment->tenant_id !== $tenant->id) {
            return response()->json(['message' => 'Доступ запрещен.'], 403);
        }

        $payment->load('payable');

        return new PaymentResource($payment);
    }

    public function process(Request $request, Payment $payment)
    {
        $tenant = $request->user()->tenant;

        if ($payment->tenant_id !== $tenant->id) {
            return response()->json(['message' => 'Доступ запрещен.'], 403);
        }

        if ($payment->status !== 'pending') {
            return response()->json(['message' => 'Платеж уже обработан.'], 400);
        }

        $request->validate([
            'payment_method' => 'required|in:card,bank_transfer,other',
        ]);

        $payment->update([
            'status' => 'processing',
            'payment_method' => $request->payment_method,
            'transaction_id' => 'TXN-' . time() . '-' . $payment->id,
        ]);

        return new PaymentResource($payment);
    }

    public function simulate(Request $request, Payment $payment)
    {
        $tenant = $request->user()->tenant;

        if ($payment->tenant_id !== $tenant->id) {
            return response()->json(['message' => 'Доступ запрещен.'], 403);
        }

        if ($payment->status !== 'pending' && $payment->status !== 'processing') {
            return response()->json(['message' => 'Платеж уже обработан.'], 400);
        }

        $payment->markAsCompleted();

        return new PaymentResource($payment);
    }
}
