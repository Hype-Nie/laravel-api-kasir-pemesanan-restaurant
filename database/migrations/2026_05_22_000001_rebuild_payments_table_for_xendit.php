<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        if (Schema::hasTable('payments')) {
            Schema::rename('payments', 'payments_old');
        }

        Schema::table('payments_old', function (Blueprint $table) {
            $table->dropForeign('payments_order_id_foreign');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->enum('method', ['card', 'bank', 'cash', 'xendit'])->nullable();
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded', 'expired'])->default('pending');
            $table->decimal('amount', 12, 2);
            $table->string('transaction_id')->nullable();
            $table->string('provider')->nullable();
            $table->string('external_id')->nullable()->unique();
            $table->string('xendit_invoice_id')->nullable()->unique();
            $table->string('invoice_url')->nullable();
            $table->string('invoice_status')->nullable();
            $table->string('channel_code')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('webhook_payload')->nullable();
            $table->timestamps();
        });

        DB::statement('
            INSERT INTO payments (id, order_id, method, status, amount, transaction_id, created_at, updated_at)
            SELECT id, order_id, method, status, amount, transaction_id, created_at, updated_at
            FROM payments_old
        ');

        Schema::drop('payments_old');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::rename('payments', 'payments_new');

        Schema::table('payments_new', function (Blueprint $table) {
            $table->dropForeign('payments_order_id_foreign');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->enum('method', ['card', 'bank', 'cash']);
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->decimal('amount', 12, 2);
            $table->string('transaction_id')->nullable();
            $table->timestamps();
        });

        DB::statement('
            INSERT INTO payments (id, order_id, method, status, amount, transaction_id, created_at, updated_at)
            SELECT id, order_id, method, status, amount, transaction_id, created_at, updated_at
            FROM payments_new
        ');

        Schema::drop('payments_new');

        Schema::enableForeignKeyConstraints();
    }
};
