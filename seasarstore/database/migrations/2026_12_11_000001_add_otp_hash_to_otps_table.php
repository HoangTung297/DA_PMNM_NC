<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('otps', function (Blueprint $table): void {
            $table->string('otp_hash')->nullable()->after('otp_code');
        });
    }

    public function down(): void
    {
        Schema::table('otps', function (Blueprint $table): void {
            $table->dropColumn('otp_hash');
        });
    }
};
