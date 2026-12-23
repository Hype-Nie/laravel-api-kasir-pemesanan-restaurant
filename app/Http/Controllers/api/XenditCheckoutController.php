<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\XenditInvoiceService;
use Illuminate\Http\Request;

class XenditCheckoutController extends Controller
{
    public function __construct(private XenditInvoiceService $xendit) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'success_redirect_url' => ['nullable', 'url', 'max:2048'],
            'failure_redirect_url' => ['nullable', 'url', 'max:2048'],
            'payer_email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'invoice_duration' => ['nullable', 'integer', 'min:60', 'max:604800'],
        ]);

        $order = Order::findOrFail($data['order_id']);

        if ($order->total_amount <= 0) {
            return response()->json(['message' => 'Order total amount must be greater than 0.'], 422);
        }

        $existing = Payment::where('order_id', $order->id)
            ->where('provider', 'xendit')
            ->whereIn('status', ['pending', 'paid'])
            ->latest()
            ->first();

        if ($existing && $existing->invoice_url) {
            return response()->json($existing);
        }

        $externalId = 'order-'.$order->id.'-'.now()->format('YmdHis');

        $payload = array_filter([
            'external_id' => $externalId,
            'amount' => (float) $order->total_amount,
            'description' => $data['description'] ?? 'Order '.$order->order_number,
            'currency' => 'IDR',
            'invoice_duration' => $data['invoice_duration'] ?? config('services.xendit.invoice_duration'),
            'success_redirect_url' => $data['success_redirect_url'] ?? null,
            'failure_redirect_url' => $data['failure_redirect_url'] ?? null,
            'payer_email' => $data['payer_email'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');

        $invoice = $this->xendit->createInvoice($payload);

        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'xendit',
            'status' => $this->xendit->mapStatus($invoice['status'] ?? null),
            'amount' => $order->total_amount,
            'provider' => 'xendit',
            'external_id' => $externalId,
            'xendit_invoice_id' => $invoice['id'] ?? null,
            'invoice_url' => $invoice['invoice_url'] ?? null,
            'invoice_status' => $invoice['status'] ?? null,
        ]);

        return response()->json($payment, 201);
    }
}
