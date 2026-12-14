<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('order_number', 6)->nullable()->after('order_id');
        });

        DB::table('orders')
            ->select('order_id')
            ->orderBy('order_id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    do {
                        $orderNumber = (string) random_int(100000, 999999);
                    } while (DB::table('orders')->where('order_number', $orderNumber)->exists());

                    DB::table('orders')
                        ->where('order_id', $order->order_id)
                        ->update(['order_number' => $orderNumber]);
                }
            }, 'order_id');

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('order_number', 6)->nullable(false)->change();
            $table->unique('order_number');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique('orders_order_number_unique');
            $table->dropColumn('order_number');
        });
    }
};
