<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('protocol', 32)->unique();
            $table->foreignUuid('account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('stripe_invoice_id', 128)->nullable()->index();
            $table->string('stripe_payment_intent_id', 128)->nullable()->index();
            $table->string('stripe_refund_id', 128)->nullable()->unique();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->string('currency', 10)->default('brl');
            $table->string('payment_method', 32)->default('card');
            $table->string('source', 32)->default('billing_form');
            $table->string('status', 32)->default('received')->index();
            $table->string('reason', 64);
            $table->text('details')->nullable();
            $table->string('contact_email', 255);
            $table->text('decision_notes')->nullable();
            $table->foreignUuid('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
    }
};
