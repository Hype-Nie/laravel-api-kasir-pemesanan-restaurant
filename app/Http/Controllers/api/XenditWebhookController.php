<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\XenditInvoiceService;
use Illuminate\Http\Request;

class XenditWebhookController extends Controller
{
    public function handle(Request $request, XenditInvoiceService $xendit)
    {
        $expectedToken = config('services.xendit.callback_token');
        $receivedToken = $request->header('x-callback-token');

        if (empty($expectedToken) || $receivedToken !== $expectedToken) {
            return response()->json(['message' => 'Invalid callback token.'], 401);
        }

        $payload = $request->all();
        $invoiceId = $payload['id'] ?? $payload['invoice_id'] ?? null;
        $externalId = $payload['external_id'] ?? null;

        if (! $invoiceId && ! $externalId) {
            return response()->json(['message' => 'Missing invoice identifiers.'], 422);
        }

        $payment = Payment::query()
            ->when($invoiceId, fn ($query) => $query->where('xendit_invoice_id', $invoiceId))
            ->when(! $invoiceId && $externalId, fn ($query) => $query->where('external_id', $externalId))
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'Payment not found.'], 404);
        }

        $status = $payload['status'] ?? null;
        $channel = $payload['payment_channel']
            ?? $payload['payment_method']
            ?? $payload['channel_code']
            ?? null;

        $payment->update([
            'status' => $xendit->mapStatus($status),
            'invoice_status' => $status,
            'channel_code' => $channel,
            'paid_at' => $payload['paid_at'] ?? null,
            'transaction_id' => $payload['payment_id'] ?? $payment->transaction_id,
            'webhook_payload' => $payload,
        ]);

        return response()->json(['message' => 'Webhook processed']);
    }
}
