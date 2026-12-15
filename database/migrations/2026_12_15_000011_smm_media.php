<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // image / video attached to an SMM WhatsApp message; shown on a public page /m/{code} (WhatsApp makes a preview)
        Schema::create('smm_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('code', 16)->unique();
            $t->string('path');
            $t->string('type', 10); // image / video
            $t->unsignedInteger('views')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smm_media');
    }
};
