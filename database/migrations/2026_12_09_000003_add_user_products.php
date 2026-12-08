<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'product_ids')) {
            Schema::table('users', fn (Blueprint $t) => $t->json('product_ids')->nullable()); // agent: only these products (null = all)
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('product_ids'));
    }
};
