<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('leads', 'attempts_before')) {
            // tries made before the current agent got the lead (so a reassigned lead gets fresh tries)
            Schema::table('leads', fn (Blueprint $t) => $t->unsignedInteger('attempts_before')->default(0));
        }
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $t) => $t->dropColumn('attempts_before'));
    }
};
