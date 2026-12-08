<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->text('admin_remark')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('rating_remark')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropColumn(['admin_remark', 'rating', 'rating_remark']);
        });
    }
};
