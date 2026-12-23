<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index()
    {
        return response()->json(Payment::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'method' => ['required', Rule::in(['card', 'bank', 'cash', 'xendit'])],
            'status' => ['sometimes', Rule::in(['pending', 'paid', 'failed', 'refunded', 'expired'])],
            'amount' => ['required', 'numeric', 'min:0'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = Payment::create($data);

        return response()->json($payment, 201);
    }

    public function show(Payment $payment)
    {
        return response()->json($payment);
    }

    public function update(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'order_id' => ['sometimes', 'required', 'exists:orders,id'],
            'method' => ['sometimes', 'required', Rule::in(['card', 'bank', 'cash', 'xendit'])],
            'status' => ['sometimes', 'required', Rule::in(['pending', 'paid', 'failed', 'refunded', 'expired'])],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0'],
            'transaction_id' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $payment->update($data);

        return response()->json($payment);
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();

        return response()->json(['message' => 'Payment deleted']);
    }
}
