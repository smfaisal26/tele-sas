<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('price', 12, 2)->default(0);
            $t->unsignedInteger('duration_days')->default(30);
            $t->unsignedInteger('max_agents')->default(0); // 0 = unlimited
            $t->json('features')->nullable();
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::table('companies', function (Blueprint $t) {
            $t->foreignId('plan_id')->nullable()->after('plan')->constrained()->nullOnDelete();
            $t->unsignedInteger('max_agents')->default(0)->after('plan_id');
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->string('plan_name');
            $t->decimal('amount', 12, 2)->default(0);
            $t->date('starts_at');
            $t->date('ends_at');
            $t->string('method')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::table('companies', function (Blueprint $t) {
            $t->dropConstrainedForeignId('plan_id');
            $t->dropColumn('max_agents');
        });
        Schema::dropIfExists('plans');
    }
};
