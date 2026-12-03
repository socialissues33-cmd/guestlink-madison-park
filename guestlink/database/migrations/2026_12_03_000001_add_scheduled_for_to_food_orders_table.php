<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('food_orders', 'scheduled_for')) {
            Schema::table('food_orders', function (Blueprint $table) {
                $table->dateTime('scheduled_for')->nullable()->after('payment_method');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('food_orders', 'scheduled_for')) {
            Schema::table('food_orders', function (Blueprint $table) {
                $table->dropColumn('scheduled_for');
            });
        }
    }
};
