<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('accounts')
            ->where('is_super_admin', false)
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->whereNotNull('phone')
            ->where('phone', '<>', '')
            ->whereNotNull('password')
            ->whereRaw('length(phone) <= 15')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('customers')
                    ->whereColumn('customers.account_id', 'accounts.account_id');
            })
            ->orderBy('account_id')
            ->chunkById(100, function ($accounts): void {
                foreach ($accounts as $account) {
                    $customer = DB::table('customers')
                        ->where('email', $account->email)
                        ->first();

                    if ($customer) {
                        if ($customer->account_id !== null) {
                            continue;
                        }

                        $phoneIsInUse = DB::table('customers')
                            ->where('phone', $account->phone)
                            ->where('customer_id', '<>', $customer->customer_id)
                            ->exists();
                        if ($phoneIsInUse) {
                            continue;
                        }

                        DB::table('customers')
                            ->where('customer_id', $customer->customer_id)
                            ->whereNull('account_id')
                            ->update([
                                'account_id' => $account->account_id,
                                'full_name' => $account->full_name ?: $account->username,
                                'phone' => $account->phone,
                                'password' => $account->password,
                                'status' => $account->status,
                                'updated_at' => now(),
                            ]);

                        continue;
                    }

                    if (DB::table('customers')->where('phone', $account->phone)->exists()) {
                        continue;
                    }

                    $now = now();
                    DB::table('customers')->insert([
                        'account_id' => $account->account_id,
                        'full_name' => $account->full_name ?: $account->username,
                        'address' => 'Chưa cập nhật',
                        'phone' => $account->phone,
                        'email' => $account->email,
                        'password' => $account->password,
                        'register_date' => $account->created_date ?? $now,
                        'status' => $account->status,
                        'last_login' => $account->last_login,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }, 'account_id');
    }

    public function down(): void
    {
        // Keep backfilled customer profiles to preserve any orders linked after migration.
    }
};
