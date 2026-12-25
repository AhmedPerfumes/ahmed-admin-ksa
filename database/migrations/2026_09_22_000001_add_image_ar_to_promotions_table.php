<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promotions') && !Schema::hasColumn('promotions', 'image_ar')) {
            Schema::table('promotions', function (Blueprint $table) {
                $table->string('image_ar')->nullable()->after('image');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('promotions') && Schema::hasColumn('promotions', 'image_ar')) {
            Schema::table('promotions', function (Blueprint $table) {
                $table->dropColumn('image_ar');
            });
        }
    }
};

