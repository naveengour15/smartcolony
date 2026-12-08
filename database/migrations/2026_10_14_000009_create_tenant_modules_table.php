<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $moduleNames = [
        'users',
        'maintenance-bills',
        'expenses',
        'complaints',
        'visitors',
        'notices',
        'events',
        'event-organisers',
        'event-rsvps',
        'event-payments',
        'parking-slots',
        'service-providers',
        'community-posts',
        'healthcare-contacts',
        'job-posts',
        'roles',
    ];

    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['tenant_id', 'name']);
        });

        $now = now();
        $rows = [];
        foreach (DB::table('tenants')->pluck('id') as $tenantId) {
            foreach ($this->moduleNames as $name) {
                $rows[] = [
                    'tenant_id' => $tenantId,
                    'name' => $name,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('modules')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
