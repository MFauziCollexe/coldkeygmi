<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_customer_user')->default(false);
        });

        if (Schema::hasColumn('users', 'customer_id')) {
            DB::table('users')
                ->whereNotNull('customer_id')
                ->update(['is_customer_user' => true]);
        }

        if (Schema::hasTable('customer_user')) {
            DB::table('users')
                ->whereIn('id', DB::table('customer_user')->select('user_id'))
                ->update(['is_customer_user' => true]);
        }

        if (Schema::hasColumn('users', 'customer_access_blocked')) {
            DB::table('users')
                ->where('customer_access_blocked', true)
                ->update(['is_customer_user' => true]);

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('customer_access_blocked');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('customer_access_blocked')->default(false);
            $table->dropColumn('is_customer_user');
        });
    }
};
