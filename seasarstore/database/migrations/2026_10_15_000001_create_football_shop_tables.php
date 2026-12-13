<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('categories', function (Blueprint $table) {
            $table->id('category_id');
            $table->string('category_name', 100)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id('brand_id');
            $table->string('brand_name', 100)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('leagues', function (Blueprint $table) {
            $table->id('league_id');
            $table->string('league_name', 100)->unique();
            $table->string('country', 50)->nullable();
            $table->string('logo_url', 255)->nullable();
            $table->string('type', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->id('team_id');
            $table->string('team_name', 100)->unique();
            $table->foreignId('league_id')->nullable()->constrained('leagues', 'league_id')->nullOnDelete();
            $table->string('country', 50)->nullable();
            $table->string('logo_url', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('product_sizes', function (Blueprint $table) {
            $table->id('size_id');
            $table->string('size_name', 20);
            $table->string('size_type', 20);
            $table->unique(['size_name', 'size_type']);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id('product_id');
            $table->string('product_name', 150);
            $table->longText('description')->nullable();
            $table->foreignId('category_id')->constrained('categories', 'category_id')->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained('brands', 'brand_id')->cascadeOnDelete();
            $table->foreignId('league_id')->nullable()->constrained('leagues', 'league_id')->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('teams', 'team_id')->nullOnDelete();
            $table->string('unit', 20)->default('Cái');
            $table->decimal('import_price', 12, 2)->nullable();
            $table->decimal('selling_price', 12, 2)->default(0);
            $table->decimal('discount', 5, 2)->default(0);
            $table->string('season', 20)->nullable();
            $table->string('player_name', 100)->nullable();
            $table->string('kit_type', 20)->nullable();
            $table->string('version', 20)->nullable();
            $table->string('target_group', 20)->nullable();
            $table->string('status', 20)->default('Active');
            $table->timestamps();
            $table->index('category_id');
            $table->index('brand_id');
            $table->index('league_id');
            $table->index('team_id');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id('image_id');
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->string('image_url', 255);
            $table->boolean('is_main')->default(false);
            $table->timestamps();
            $table->index('product_id');
        });

        Schema::create('product_size_mappings', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->foreignId('size_id')->constrained('product_sizes', 'size_id')->cascadeOnDelete();
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->primary(['product_id', 'size_id']);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id('customer_id');
            $table->string('full_name', 100);
            $table->string('address', 255);
            $table->string('phone', 15)->unique();
            $table->string('email', 100)->unique();
            $table->string('password', 255);
            $table->timestamp('register_date')->useCurrent();
            $table->boolean('status')->default(true);
            $table->timestamp('last_login')->nullable();
            $table->timestamps();
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id('account_id');
            $table->string('username', 50)->unique();
            $table->string('full_name', 100)->nullable();
            $table->string('password', 255);
            $table->string('email', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->timestamp('created_date')->useCurrent();
            $table->boolean('status')->default(true);
            $table->timestamp('last_login')->nullable();
            $table->boolean('is_super_admin')->default(false);
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id('cart_id');
            $table->foreignId('customer_id')->unique()->constrained('customers', 'customer_id')->cascadeOnDelete();
            $table->timestamp('created_date')->useCurrent();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id('cart_item_id');
            $table->foreignId('cart_id')->constrained('carts', 'cart_id')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->foreignId('size_id')->constrained('product_sizes', 'size_id')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unique(['cart_id', 'product_id', 'size_id']);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id('order_id');
            $table->foreignId('customer_id')->constrained('customers', 'customer_id')->cascadeOnDelete();
            $table->timestamp('order_date')->useCurrent();
            $table->string('status', 20)->default('Pending');
            $table->string('receiver_name', 100);
            $table->string('receiver_phone', 15);
            $table->string('shipping_address', 255);
            $table->string('payment_method', 20)->default('COD');
            $table->text('note')->nullable();
            $table->decimal('shipping_fee', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_price', 12, 2)->default(0);
            $table->timestamps();
            $table->index('customer_id');
        });

        Schema::create('order_details', function (Blueprint $table) {
            $table->id('order_detail_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->foreignId('size_id')->constrained('product_sizes', 'size_id')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount', 5, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->nullable();
            $table->timestamp('created_date')->useCurrent();
            $table->timestamps();
            $table->unique(['order_id', 'product_id', 'size_id']);
        });

        Schema::create('otps', function (Blueprint $table) {
            $table->id('otp_id');
            $table->string('email');
            $table->string('otp_code', 10);
            $table->string('purpose', 20);
            $table->timestamp('expiry_time');
            $table->boolean('is_used')->default(false);
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->timestamp('created_date')->useCurrent();
            $table->timestamps();
            $table->index(['email', 'purpose', 'is_used']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id('setting_id');
            $table->string('store_name', 255)->nullable();
            $table->string('store_email', 255)->nullable();
            $table->string('currency', 10)->default('VND');
            $table->decimal('shipping_fee', 12, 2)->default(0);
            $table->timestamp('created_date')->useCurrent();
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        $tables = [
            'system_settings',
            'otps',
            'order_details',
            'orders',
            'cart_items',
            'carts',
            'accounts',
            'customers',
            'product_size_mappings',
            'product_images',
            'products',
            'teams',
            'leagues',
            'brands',
            'categories',
            'product_sizes',
        ];

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }
};
