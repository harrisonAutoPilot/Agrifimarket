<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demand_requests', function (Blueprint $table) {
            $table->decimal('published_price_per_kg', 12, 2)->nullable()->after('price_per_kg');
        });

        Schema::table('trades', function (Blueprint $table) {
            $table->decimal('desk_margin', 14, 2)->default(0)->after('platform_fee');
        });
    }

    public function down(): void
    {
        Schema::table('demand_requests', function (Blueprint $table) {
            $table->dropColumn('published_price_per_kg');
        });

        Schema::table('trades', function (Blueprint $table) {
            $table->dropColumn('desk_margin');
        });
    }
};
