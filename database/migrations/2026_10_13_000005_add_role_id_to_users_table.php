<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tenants = DB::table('tenants')->pluck('id');

        foreach ($tenants as $tenantId) {
            $hasResidentRole = DB::table('roles')
                ->where('tenant_id', $tenantId)
                ->whereRaw('LOWER(name) = ?', ['resident'])
                ->exists();

            if (! $hasResidentRole) {
                DB::table('roles')->insert([
                    'tenant_id' => $tenantId,
                    'name' => 'Resident',
                    'color' => '#5B6472',
                    'permissions' => json_encode(['View residents']),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable()->after('role');
            $table->index(['tenant_id', 'role_id']);
            $table->foreign('role_id')->references('id')->on('roles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropIndex(['tenant_id', 'role_id']);
            $table->dropColumn('role_id');
        });
    }
};
