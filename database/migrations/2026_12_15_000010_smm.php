<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SMM (WhatsApp marketing) uses the same uploaded leads, with its own agent assignment
        Schema::table('leads', function (Blueprint $t) {
            $t->unsignedBigInteger('smm_agent_id')->nullable()->index();
            $t->unsignedInteger('wa_clicks')->default(0);
            $t->timestamp('wa_last_at')->nullable();
        });
        Schema::create('smm_clicks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('lead_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('phone', 20);
            $t->string('device', 10)->nullable();   // mobile / app / web
            $t->text('message')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smm_clicks');
        Schema::table('leads', fn (Blueprint $t) => $t->dropColumn(['smm_agent_id', 'wa_clicks', 'wa_last_at']));
    }
};
