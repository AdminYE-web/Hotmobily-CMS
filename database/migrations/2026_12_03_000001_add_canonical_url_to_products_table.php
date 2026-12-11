<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'canonical_url')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->string('canonical_url', 2048)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'canonical_url')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('canonical_url');
            });
        }
    }
};
