<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('remember_token', 100)->nullable()->after('password')->change();
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('remember_token', 100)->nullable()->after('updated_at')->change();
        });
    }
};
