<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\XenditInvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class XenditPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_xendit_payment(): void
    {
        $user = User::factory()->create();
        $order = Order::create([
            'order_number' => 'ORD-1001',
            'user_id' => $user->id,
            'total_amount' => 100000,
        ]);

        Sanctum::actingAs($user);

        $this->mock(XenditInvoiceService::class, function ($mock) {
            $mock->shouldReceive('createInvoice')
                ->once()
                ->andReturn([
                    'id' => 'inv-123',
                    'invoice_url' => 'https://invoice.example/123',
                    'status' => 'PENDING',
                ]);
            $mock->shouldReceive('mapStatus')
                ->once()
                ->andReturn('pending');
        });

        $response = $this->postJson('/api/payments/xendit/checkout', [
            'order_id' => $order->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'provider' => 'xendit',
                'invoice_url' => 'https://invoice.example/123',
                'xendit_invoice_id' => 'inv-123',
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'provider' => 'xendit',
            'xendit_invoice_id' => 'inv-123',
            'status' => 'pending',
        ]);
    }

    public function test_webhook_updates_payment(): void
    {
        config(['services.xendit.callback_token' => 'test-token']);

        $user = User::factory()->create();
        $order = Order::create([
            'order_number' => 'ORD-2001',
            'user_id' => $user->id,
            'total_amount' => 50000,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'xendit',
            'status' => 'pending',
            'amount' => 50000,
            'provider' => 'xendit',
            'external_id' => 'order-2001',
            'xendit_invoice_id' => 'inv-200',
        ]);

        $this->mock(XenditInvoiceService::class, function ($mock) {
            $mock->shouldReceive('mapStatus')
                ->once()
                ->andReturn('paid');
        });

        $response = $this->postJson('/api/payments/xendit/webhook', [
            'id' => 'inv-200',
            'external_id' => 'order-2001',
            'status' => 'PAID',
            'payment_channel' => 'BCA',
            'paid_at' => now()->toIso8601String(),
        ], [
            'x-callback-token' => 'test-token',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Webhook processed']);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
            'channel_code' => 'BCA',
        ]);
    }
}
