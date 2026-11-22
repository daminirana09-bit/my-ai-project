<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Calls with recordings (cloud telephony or uploaded), lead score, timed reminders, email and SMS automation. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_activities', function (Blueprint $t) {
            $t->string('call_sid', 80)->nullable()->index();     // id of the call at the telephony provider
            $t->string('call_status', 20)->nullable();           // ringing | completed | no-answer | busy | failed
            $t->string('direction', 8)->nullable();              // out | in
            $t->text('recording_url')->nullable();               // encrypted: where the provider keeps it, until copied here
            $t->string('recording_path')->nullable();            // our private copy
        });
        Schema::table('leads', function (Blueprint $t) {
            $t->time('next_follow_up_time')->nullable();
            $t->timestamp('reminded_at')->nullable();
            $t->timestamp('missed_alert_at')->nullable();
            $t->unsignedTinyInteger('score')->nullable()->index();
            $t->text('score_reasons')->nullable();
            $t->timestamp('scored_at')->nullable();
        });
        Schema::table('company_settings', function (Blueprint $t) {
            $t->text('telephony_config')->nullable(); // encrypted
            $t->text('sms_config')->nullable();       // encrypted
        });
        Schema::table('followup_rules', function (Blueprint $t) {
            $t->string('channel', 10)->default('whatsapp'); // whatsapp | email | sms
            $t->string('email_subject', 150)->nullable();
            $t->string('sms_template_id', 64)->nullable();
        });
        Schema::table('followup_logs', function (Blueprint $t) {
            $t->string('channel', 10)->default('whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('followup_logs', fn (Blueprint $t) => $t->dropColumn('channel'));
        Schema::table('followup_rules', fn (Blueprint $t) => $t->dropColumn(['channel', 'email_subject', 'sms_template_id']));
        Schema::table('company_settings', fn (Blueprint $t) => $t->dropColumn(['telephony_config', 'sms_config']));
        Schema::table('leads', function (Blueprint $t) {
            $t->dropIndex(['score']);
            $t->dropColumn(['next_follow_up_time', 'reminded_at', 'missed_alert_at', 'score', 'score_reasons', 'scored_at']);
        });
        Schema::table('lead_activities', function (Blueprint $t) {
            $t->dropIndex(['call_sid']);
            $t->dropColumn(['call_sid', 'call_status', 'direction', 'recording_url', 'recording_path']);
        });
    }
};
