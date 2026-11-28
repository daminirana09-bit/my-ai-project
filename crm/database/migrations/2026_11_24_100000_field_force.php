<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Field force (MR): doctors/chemists/stockists, daily call reports, tour plans and samples. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $t) {
            $t->text('field_config')->nullable(); // doctors on/off, visits per month by class
        });

        Schema::create('field_contacts', function (Blueprint $t) {
            $t->id();
            $t->string('type', 12)->index();              // doctor | chemist | stockist | hospital
            $t->string('name', 150);
            $t->string('speciality', 80)->nullable();
            $t->string('qualification', 80)->nullable();
            $t->string('class', 1)->default('B');         // A | B | C: how often to meet
            $t->string('firm', 150)->nullable();          // clinic, shop or hospital
            $t->string('area', 100)->nullable()->index();
            $t->string('city', 80)->nullable();
            $t->text('phone')->nullable();                // encrypted
            $t->string('phone_hash', 64)->nullable()->index();
            $t->text('email')->nullable();                // encrypted
            $t->date('birthday')->nullable();
            $t->date('anniversary')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['owner_id', 'active']);
        });

        Schema::create('daily_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('status', 10)->default('draft');   // draft | submitted | approved | rejected
            $t->string('area', 150)->nullable();
            $t->foreignId('worked_with')->nullable()->constrained('users')->nullOnDelete(); // joint work
            $t->text('remarks')->nullable();
            $t->text('next_plan')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 500)->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'date']);
            $t->index(['date', 'status']);
        });

        Schema::create('daily_report_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('daily_report_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 12);                        // doctor | chemist | stockist | hospital | lead | other
            $t->foreignId('field_contact_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 150)->nullable();           // "other": who was met
            $t->time('time')->nullable();
            $t->text('products')->nullable();              // JSON: product ids talked about
            $t->text('samples')->nullable();               // JSON: [{product_id, qty}]
            $t->decimal('order_value', 12, 2)->default(0); // POB
            $t->string('order_note', 500)->nullable();
            $t->text('remarks')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->unsignedInteger('distance_m')->nullable();
            $t->timestamps();
            $t->index(['field_contact_id', 'created_at']);
        });

        Schema::create('tour_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('month', 7);                       // 2026-12
            $t->string('status', 10)->default('draft');   // draft | submitted | approved | rejected
            $t->text('days')->nullable();                 // JSON: {"2026-12-01": {"area": "...", "note": "...", "with": user id}}
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 500)->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'month']);
        });

        Schema::create('sample_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();   // whose stock
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->integer('qty');                                           // + given to the MR, − handed out
            $t->string('reason', 20);                                     // issued | given | returned | correction
            $t->foreignId('daily_report_entry_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('note', 255)->nullable();
            $t->date('date');
            $t->timestamps();
            $t->index(['user_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_moves');
        Schema::dropIfExists('tour_plans');
        Schema::dropIfExists('daily_report_entries');
        Schema::dropIfExists('daily_reports');
        Schema::dropIfExists('field_contacts');
        Schema::table('company_settings', fn (Blueprint $t) => $t->dropColumn('field_config'));
    }
};
