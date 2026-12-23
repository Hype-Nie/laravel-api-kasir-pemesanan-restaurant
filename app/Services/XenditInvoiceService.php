<?php

namespace App\Services;

use Xendit\Configuration;
use Xendit\Invoice\CreateInvoiceRequest;
use Xendit\Invoice\InvoiceApi;

class XenditInvoiceService
{
    private InvoiceApi $api;

    public function __construct()
    {
        $secretKey = config('services.xendit.secret_key');

        if (empty($secretKey)) {
            throw new \RuntimeException('Xendit secret key is not configured.');
        }

        Configuration::setXenditKey($secretKey);

        $this->api = new InvoiceApi;
    }

    public function createInvoice(array $payload): array
    {
        $request = new CreateInvoiceRequest($payload);
        $invoice = $this->api->createInvoice($request, null);

        return $invoice->jsonSerialize();
    }

    public function mapStatus(?string $status): string
    {
        $normalized = strtoupper((string) $status);

        return match ($normalized) {
            'PAID', 'SETTLED' => 'paid',
            'EXPIRED' => 'expired',
            'FAILED' => 'failed',
            default => 'pending',
        };
    }
}
