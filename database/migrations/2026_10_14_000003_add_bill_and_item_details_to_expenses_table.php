<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'bill_no')) {
                $table->string('bill_no', 100)->nullable();
            }
            if (! Schema::hasColumn('expenses', 'bill_photo')) {
                $table->string('bill_photo')->nullable();
            }
            if (! Schema::hasColumn('expenses', 'items_detail')) {
                $table->json('items_detail')->nullable();
            }
        });
    }

    public function down(): void
    {
        $columns = array_filter(
            ['bill_no', 'bill_photo', 'items_detail'],
            fn (string $column): bool => Schema::hasColumn('expenses', $column)
        );

        if ($columns !== []) {
            Schema::table('expenses', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
