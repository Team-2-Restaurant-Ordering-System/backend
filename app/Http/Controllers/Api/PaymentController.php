<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    // GET: /api/payments
    public function index()
    {
        $payments = Payment::with([
            'order',
            'user',
            'diningSession',
        ])->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Payments retrieved successfully.',
            'data' => $payments,
        ]);
    }

    // POST: /api/payments
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'amount' => 'required|numeric|gt:0|max:99999999.99',
            'payment_method' => [
                'required',
                Rule::in(array_column(PaymentMethod::cases(), 'value')),
            ],
            'transaction_ref' => 'nullable|string|max:100|unique:payments,transaction_ref',
            'notes' => 'nullable|string',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        $payment = Payment::create([
            'order_id' => $order->id,
            'dining_session_id' => $order->session_id,
            'user_id' => $request->user()->id,
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'status' => PaymentStatus::Pending,
            'transaction_ref' => $validated['transaction_ref'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment created successfully.',
            'data' => $payment->load(['order', 'user', 'diningSession']),
        ], 201);
    }

    // GET: /api/payments/{id}
    public function show(string $id)
    {
        $payment = Payment::with([
            'order',
            'user',
            'diningSession',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }

    // PATCH: /api/payments/{id}/status
    public function updateStatus(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(array_column(PaymentStatus::cases(), 'value')),
            ],
            'transaction_ref' => 'nullable|string|max:100|unique:payments,transaction_ref,' . $id,
            'notes' => 'nullable|string',
        ]);

        $payment = Payment::findOrFail($id);

        if (!$payment->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending payments can change status.',
            ], 422);
        }

        $status = PaymentStatus::from($validated['status']);

        switch ($status) {
            case PaymentStatus::Paid:
                $payment->markAsPaid(
                    $validated['transaction_ref'] ?? null
                );
                break;

            case PaymentStatus::Failed:
                $payment->markAsFailed($validated['notes'] ?? null);
                break;

            case PaymentStatus::Refunded:
                return response()->json([
                    'success' => false,
                    'message' => 'A pending payment cannot be refunded.',
                ], 422);

            case PaymentStatus::Cancelled:
                $payment->markAsCancelled($validated['notes'] ?? null);
                break;

            case PaymentStatus::Pending:
                break;
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment status updated successfully.',
            'data' => $payment->fresh()->load('order'),
        ]);
    }

    // GET: /api/orders/{orderId}/payment
    public function getByOrder(string $orderId)
    {
        $order = Order::findOrFail($orderId);

        $payments = $order->payments()->latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'Order payments retrieved successfully.',
            'data' => $payments,
        ]);
    }
}
