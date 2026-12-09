<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->string('referral_code', 20)->nullable()->unique();
            $t->unsignedBigInteger('referred_by')->nullable()->index(); // company id that referred this one
        });
        Schema::table('registrations', function (Blueprint $t) {
            $t->string('referral_code', 20)->nullable();
        });
        // commission earned by a referrer company when a referred company pays
        Schema::create('referral_commissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();       // referrer (earns)
            $t->unsignedBigInteger('from_company_id')->nullable();              // referred company (paid)
            $t->string('from_name')->nullable();
            $t->string('type')->default('signup');                              // signup / renew
            $t->decimal('base_amount', 12, 2)->default(0);
            $t->decimal('percent', 5, 2)->default(0);
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('status')->default('unpaid');                            // unpaid / paid
            $t->timestamp('paid_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');
        Schema::table('registrations', fn (Blueprint $t) => $t->dropColumn('referral_code'));
        Schema::table('companies', function (Blueprint $t) { $t->dropUnique(['referral_code']); $t->dropColumn(['referral_code', 'referred_by']); });
    }
};
