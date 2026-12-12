<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lotus_events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('lotus_proofs', function (Blueprint $table) {
            $table->id();
            $table->string('stage', 30);
            $table->string('caption');
            $table->string('image_path');
            $table->boolean('published')->default(true);
            $table->timestamps();
        });
        Schema::create('lotus_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('lotus_event_id')->nullable()->constrained('lotus_events')->nullOnDelete();
            $table->string('fandom', 50)->nullable()->index();
            $table->string('merch_type', 20)->nullable()->index();
            $table->string('ready_location', 3)->nullable();
            $table->boolean('benefit_required')->default(false);
        });
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->string('x_account', 100)->nullable();
            $table->text('address')->nullable();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('checkout_group')->nullable()->index();
            $table->timestamp('policy_accepted_at')->nullable();
            $table->string('fulfillment_choice', 16)->nullable();
            $table->timestamp('shopee_checked_out_at')->nullable();
            $table->timestamp('resold_at')->nullable();
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->text('benefit')->nullable();
            $table->unsignedInteger('cancelled_qty')->default(0);
            $table->unsignedInteger('refunded_qty')->default(0);
            $table->text('refund_note')->nullable();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedTinyInteger('payment_stage')->nullable()->index();
            $table->timestamp('proof_retry_until')->nullable();
            $table->timestamp('penalty_frozen_at')->nullable();
            $table->string('package_size', 10)->nullable();
            $table->string('shopee_url', 500)->nullable();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->string('lotus_method', 12)->default('bank');
            $table->unsignedInteger('method_fee')->default(0);
            $table->string('fulfillment_choice', 16)->nullable();
        });
        Schema::create('lotus_invoice_orders', function (Blueprint $table) {
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->primary(['invoice_id', 'order_id']);
        });
        Schema::create('lotus_reminders', function (Blueprint $table) {
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->unsignedSmallInteger('period');
            $table->timestamp('sent_at');
            $table->primary(['invoice_id', 'kind', 'period']);
        });
        Schema::create('lotus_personal_contacts', function (Blueprint $table) {
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('period');
            $table->timestamp('contacted_at');
            $table->primary(['invoice_id', 'period']);
        });
    }

    public function down(): void
    {
        foreach (['lotus_personal_contacts', 'lotus_reminders', 'lotus_invoice_orders'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn(['lotus_method', 'method_fee', 'fulfillment_choice']));
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn(['payment_stage', 'proof_retry_until', 'penalty_frozen_at', 'package_size', 'shopee_url']));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['benefit', 'cancelled_qty', 'refunded_qty', 'refund_note']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['checkout_group', 'policy_accepted_at', 'fulfillment_choice', 'shopee_checked_out_at', 'resold_at']));
        Schema::table('customer_profiles', fn (Blueprint $t) => $t->dropColumn(['x_account', 'address']));
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('lotus_event_id');
            $t->dropColumn(['fandom', 'merch_type', 'ready_location', 'benefit_required']);
        });
        foreach (['lotus_settings', 'lotus_proofs', 'lotus_events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
