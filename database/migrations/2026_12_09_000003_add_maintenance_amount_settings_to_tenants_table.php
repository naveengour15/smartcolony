<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->decimal('default_maintenance_amount', 10, 2)->default(500)->after('is_active');
            $table->decimal('next_maintenance_amount', 10, 2)->nullable()->after('default_maintenance_amount');
            $table->string('next_maintenance_effective_month', 7)->nullable()->after('next_maintenance_amount');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'default_maintenance_amount',
                'next_maintenance_amount',
                'next_maintenance_effective_month',
            ]);
        });
    }
};
