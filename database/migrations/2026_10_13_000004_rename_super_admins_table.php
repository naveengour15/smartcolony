<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('super_admin') && Schema::hasTable('super_admins')) {
            Schema::rename('super_admins', 'super_admin');
        }

        if (Schema::hasTable('super_admin') && Schema::hasColumn('super_admin', 'mobile')) {
            Schema::table('super_admin', function (Blueprint $table) {
                $table->string('mobile', 15)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('super_admins') && Schema::hasTable('super_admin')) {
            Schema::rename('super_admin', 'super_admins');
        }
    }
};
