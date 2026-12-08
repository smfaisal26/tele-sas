<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('plan')->default('basic');
            $t->date('expires_at')->nullable();
            $t->boolean('active')->default(true);
            $t->json('features')->nullable();   // which modules super admin enabled
            $t->json('settings')->nullable();   // dialer gap, masking, courier keys ...
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone')->nullable();
            $t->string('employee_id')->nullable();
            $t->string('role', 20)->default('agent'); // super_admin, admin, manager, team_leader, agent
            $t->foreignId('team_leader_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('permissions')->nullable();
            $t->boolean('active')->default(true);
            $t->decimal('wallet', 12, 2)->default(0);
            $t->string('live_status', 20)->default('offline'); // offline, ready, on_call, break
            $t->timestamp('last_seen_at')->nullable();
            $t->string('password');
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration');
        });
        Schema::create('cache_locks', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('owner');
            $t->integer('expiration');
        });

        Schema::create('login_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('ip', 45)->nullable();
            $t->string('agent')->nullable();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('sku')->nullable();
            $t->string('image')->nullable();
            $t->decimal('price', 12, 2)->default(0);
            $t->decimal('offer_price', 12, 2)->nullable();
            $t->decimal('cost_price', 12, 2)->default(0);
            $t->integer('stock')->default(0);
            $t->integer('low_stock_alert')->default(5);
            $t->text('description')->nullable();
            $t->text('call_script')->nullable();
            $t->decimal('instant_commission', 10, 2)->default(0);
            $t->decimal('tl_commission', 10, 2)->default(0);
            $t->decimal('agent_commission', 10, 2)->default(0);
            $t->decimal('delivery_inside', 10, 2)->default(60);
            $t->decimal('delivery_outside', 10, 2)->default(120);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('lead_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_group_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name')->nullable();
            $t->string('phone', 20);
            $t->string('address')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 30)->default('new');
            $t->unsignedInteger('attempts')->default(0);
            $t->timestamp('last_called_at')->nullable();
            $t->timestamp('callback_at')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'phone']);
            $t->index(['assigned_to', 'status']);
        });

        Schema::create('blacklists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('phone', 20);
            $t->string('reason')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'phone']);
        });

        Schema::create('call_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('agent_id')->constrained('users')->cascadeOnDelete();
            $t->string('status', 30);
            $t->text('note')->nullable();
            $t->unsignedInteger('duration')->default(0);
            $t->string('recording')->nullable();
            $t->text('feedback')->nullable();
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('customer_name');
            $t->string('phone', 20);
            $t->text('address');
            $t->string('area', 10)->default('inside');
            $t->decimal('subtotal', 12, 2)->default(0);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('delivery_charge', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->string('status', 30)->default('new');
            $t->string('courier')->nullable();
            $t->string('consignment_id')->nullable();
            $t->string('tracking_code')->nullable();
            $t->text('note')->nullable();
            $t->boolean('commission_paid')->default(false);
            $t->timestamps();
            $t->index(['company_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->integer('qty');
            $t->decimal('price', 12, 2);
            $t->timestamps();
        });

        Schema::create('order_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 30); // instant, agent, tl, reversal, withdraw, bonus
            $t->decimal('amount', 12, 2);
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('withdraw_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 12, 2);
            $t->string('method')->nullable();
            $t->string('status', 20)->default('pending');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['withdraw_requests', 'wallet_transactions', 'order_logs', 'order_items', 'orders', 'call_logs', 'blacklists', 'leads', 'lead_groups', 'products', 'login_histories', 'cache_locks', 'cache', 'sessions', 'users', 'companies'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
