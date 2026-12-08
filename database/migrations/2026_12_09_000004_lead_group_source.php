<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('lead_groups', 'source_id')) {
            Schema::table('lead_groups', fn (Blueprint $t) => $t->unsignedBigInteger('source_id')->nullable()->index()); // copied from which list
        }
        // backfill old copies from their note "Copied from: <name>"
        foreach (DB::table('lead_groups')->where('note', 'like', 'Copied from: %')->whereNull('source_id')->get() as $g) {
            $src = DB::table('lead_groups')->where('company_id', $g->company_id)->where('name', substr($g->note, 13))->where('id', '<', $g->id)->orderByDesc('id')->value('id');
            if ($src) DB::table('lead_groups')->where('id', $g->id)->update(['source_id' => $src]);
        }
    }

    public function down(): void
    {
        Schema::table('lead_groups', fn (Blueprint $t) => $t->dropColumn('source_id'));
    }
};
