<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadGroup;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => env('SUPER_EMAIL', 'super@tele.test')],
            ['name' => 'Super Admin', 'role' => 'super_admin', 'password' => env('SUPER_PASSWORD', 'password')]);

        if (!env('SEED_DEMO', false)) return;
        $c = Company::create(['name' => 'Demo Company', 'features' => array_fill_keys(array_keys(Company::FEATURES), true),
            'settings' => ['mask_phone' => true, 'dialer_gap' => 5, 'dialer_allowed' => true, 'auto_send_courier' => false]]);
        User::create(['company_id' => $c->id, 'name' => 'Demo Admin', 'email' => 'admin@demo.test', 'password' => 'password', 'role' => 'admin']);
        $tl = User::create(['company_id' => $c->id, 'name' => 'Demo TL', 'email' => 'tl@demo.test', 'password' => 'password', 'role' => 'team_leader']);
        $ag = User::create(['company_id' => $c->id, 'name' => 'Demo Agent', 'email' => 'agent@demo.test', 'password' => 'password', 'role' => 'agent', 'team_leader_id' => $tl->id]);
        $p = Product::create(['company_id' => $c->id, 'name' => 'Herbal Oil 100ml', 'sku' => 'HO-100', 'price' => 1200, 'offer_price' => 990,
            'cost_price' => 400, 'stock' => 100, 'description' => 'Natural herbal hair oil.', 'call_script' => "আসসালামু আলাইকুম, আমি ১০এক্স থেকে বলছি...",
            'instant_commission' => 20, 'tl_commission' => 10, 'agent_commission' => 50]);
        $g = LeadGroup::create(['company_id' => $c->id, 'name' => 'FB Leads Dec', 'product_id' => $p->id]);
        for ($i = 0; $i < 10; $i++) Lead::create(['company_id' => $c->id, 'lead_group_id' => $g->id, 'name' => "Customer $i",
            'phone' => '0171' . str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT), 'address' => 'Dhaka', 'assigned_to' => $ag->id]);
    }
}
