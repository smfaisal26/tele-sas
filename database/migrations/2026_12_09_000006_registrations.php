<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // self sign-up requests from the login page; super admin verifies payment then approves
        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->string('company_name');
            $t->string('phone');
            $t->string('admin_name');
            $t->string('admin_email');
            $t->string('password'); // already hashed
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('payment_method')->nullable();
            $t->string('sender_number')->nullable();
            $t->string('trx_id')->nullable();
            $t->string('status')->default('pending'); // pending / approved / rejected
            $t->string('note')->nullable();
            $t->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('platform_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('platform_settings');
    }
};
