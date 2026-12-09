<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->decimal('sms_balance', 12, 2)->default(0);
        });
        Schema::create('sms_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('order_id')->nullable()->index();
            $t->string('type')->nullable();          // confirm / courier / test
            $t->string('phone');
            $t->text('message');
            $t->unsignedInteger('parts')->default(1);
            $t->decimal('cost', 10, 2)->default(0);
            $t->string('status');                    // sent / failed / no_balance
            $t->string('response', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('sms_recharges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 12, 2);
            $t->string('payment_method')->nullable();
            $t->string('sender_number')->nullable();
            $t->string('status')->default('pending'); // pending / approved / rejected
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_recharges');
        Schema::dropIfExists('sms_logs');
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn('sms_balance'));
    }
};
