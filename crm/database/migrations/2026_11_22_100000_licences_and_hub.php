<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subscriptions. Every install keeps its licence state (company_settings.licence). The Solvix Hub
 * tables are used only on Solvix's own install, where Solvix sells and renews licences.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $t) {
            $t->text('licence')->nullable();     // encrypted: key, plan, valid until, users, last check
            $t->text('hub_config')->nullable();  // encrypted: Razorpay keys, payment instructions (Solvix only)
        });

        Schema::create('hub_plans', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->decimal('price_monthly', 10, 2)->nullable();
            $t->decimal('price_yearly', 10, 2)->nullable();
            $t->unsignedInteger('max_users')->nullable(); // null = no limit
            $t->string('features', 500)->nullable();
            $t->boolean('active')->default(true);
            $t->string('razorpay_plan_monthly')->nullable();
            $t->string('razorpay_plan_yearly')->nullable();
            $t->timestamps();
        });

        Schema::create('hub_customers', function (Blueprint $t) {
            $t->id();
            $t->string('company', 150);
            $t->string('contact_name', 100)->nullable();
            $t->text('email')->nullable();   // encrypted
            $t->text('phone')->nullable();   // encrypted
            $t->string('gstin', 20)->nullable();
            $t->string('city', 80)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('hub_licences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('hub_customer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('hub_plan_id')->constrained();
            $t->text('key');                              // encrypted; signs every answer to the install
            $t->char('key_hash', 64)->unique();           // to find the licence from a key
            $t->string('period', 8)->default('monthly');  // monthly | yearly
            $t->string('status', 10)->default('active');  // active | suspended | cancelled
            $t->date('valid_until');
            $t->unsignedInteger('max_users')->nullable(); // overrides the plan when set
            $t->string('domain', 190)->nullable();        // site the key is used on (set at activation)
            $t->string('install_id', 64)->nullable();
            $t->string('version', 20)->nullable();
            $t->unsignedInteger('active_users')->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->string('razorpay_subscription_id')->nullable()->index();
            $t->text('subscription_url')->nullable();
            $t->timestamps();
        });

        Schema::create('hub_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('hub_licence_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('method', 12);                     // razorpay | upi | bank | cash | cheque | other
            $t->string('reference', 120)->nullable();
            $t->string('gateway_id', 64)->nullable()->unique(); // Razorpay payment id: each payment counted once
            $t->date('period_from');
            $t->date('period_to');
            $t->string('receipt_no', 30)->unique();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('paid_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_payments');
        Schema::dropIfExists('hub_licences');
        Schema::dropIfExists('hub_customers');
        Schema::dropIfExists('hub_plans');
        Schema::table('company_settings', fn (Blueprint $t) => $t->dropColumn(['licence', 'hub_config']));
    }
};
