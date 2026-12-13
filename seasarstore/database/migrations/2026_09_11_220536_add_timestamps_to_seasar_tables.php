<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tablesToUpdate = [
            'products' => ['created_at', 'updated_at'],
            'categories' => ['created_at', 'updated_at'],
            'order_details' => ['created_at', 'updated_at'],
        ];

        foreach ($tablesToUpdate as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    Schema::table($table, function (Blueprint $tableBlueprint) use ($column) {
                        if ($column === 'created_at') {
                            $tableBlueprint->timestamp('created_at')->nullable();
                        }

                        if ($column === 'updated_at') {
                            $tableBlueprint->timestamp('updated_at')->nullable();
                        }
                    });
                }
            }
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'updated_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'updated_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        $tables = ['products', 'categories', 'order_details'];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (Schema::hasColumn($table, 'created_at')) {
                Schema::table($table, function (Blueprint $tableBlueprint) {
                    $tableBlueprint->dropColumn('created_at');
                });
            }

            if (Schema::hasColumn($table, 'updated_at')) {
                Schema::table($table, function (Blueprint $tableBlueprint) {
                    $tableBlueprint->dropColumn('updated_at');
                });
            }
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'updated_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('updated_at');
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'updated_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('updated_at');
            });
        }
    }
};