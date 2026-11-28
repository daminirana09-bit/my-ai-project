<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lead source and client type hold any Masters option (up to 100 characters). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $t) {
            $t->string('source', 100)->nullable()->change();
            $t->string('client_type', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Kept wide: shortening could cut existing values.
    }
};
