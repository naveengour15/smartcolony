<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('state')->nullable()->after('is_active');
            $table->string('city')->nullable()->after('state');
            $table->string('pincode', 20)->nullable()->after('city');
            $table->text('address')->nullable()->after('pincode');
            $table->string('colony_image')->nullable()->after('address');
            $table->string('email')->nullable()->unique()->after('colony_image');
            $table->string('password')->nullable()->after('email');
            $table->rememberToken()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn([
                'state', 'city', 'pincode', 'address', 'colony_image',
                'email', 'password', 'remember_token',
            ]);
        });
    }
};
