<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $t) {
            $t->string('type')->default('signup')->after('id'); // signup / renew
        });
    }

    public function down(): void
    {
        Schema::table('registrations', fn (Blueprint $t) => $t->dropColumn('type'));
    }
};
