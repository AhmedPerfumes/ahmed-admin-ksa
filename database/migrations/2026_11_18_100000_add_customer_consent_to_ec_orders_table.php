<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ec_orders') && !Schema::hasColumn('ec_orders', 'customer_consent')) {
            Schema::table('ec_orders', function (Blueprint $table) {
                $table->boolean('customer_consent')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ec_orders') && Schema::hasColumn('ec_orders', 'customer_consent')) {
            Schema::table('ec_orders', function (Blueprint $table) {
                $table->dropColumn('customer_consent');
            });
        }
    }
};
