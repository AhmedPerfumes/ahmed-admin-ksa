<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promotions')) {
            Schema::table('promotions', function (Blueprint $table) {
                if (!Schema::hasColumn('promotions', 'name_ar')) {
                    $table->string('name_ar')->nullable()->after('name');
                }
                if (!Schema::hasColumn('promotions', 'description_ar')) {
                    $table->text('description_ar')->nullable()->after('description');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('promotions')) {
            Schema::table('promotions', function (Blueprint $table) {
                if (Schema::hasColumn('promotions', 'description_ar')) {
                    $table->dropColumn('description_ar');
                }
                if (Schema::hasColumn('promotions', 'name_ar')) {
                    $table->dropColumn('name_ar');
                }
            });
        }
    }
};
