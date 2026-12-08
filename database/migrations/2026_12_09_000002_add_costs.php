<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $t) {
            $t->decimal('cost', 12, 2)->default(0)->after('price'); // product cost per unit at order time
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->decimal('delivery_cost', 12, 2)->default(0)->after('delivery_charge'); // what the courier charges us
        });
        // backfill existing rows
        foreach (DB::table('order_items')->whereNotNull('product_id')->get() as $i) {
            DB::table('order_items')->where('id', $i->id)->update(['cost' => DB::table('products')->where('id', $i->product_id)->value('cost_price') ?? 0]);
        }
        DB::table('orders')->update(['delivery_cost' => DB::raw('delivery_charge')]);
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('cost'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('delivery_cost'));
    }
};
