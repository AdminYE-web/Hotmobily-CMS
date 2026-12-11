<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'meta_robots')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->string('meta_robots', 20)->default('index,follow');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'meta_robots')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('meta_robots');
            });
        }
    }
};
