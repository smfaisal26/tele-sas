<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'call_via')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('call_via', 20)->nullable()); // agent's own calling app (null = company default)
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('call_via'));
    }
};
