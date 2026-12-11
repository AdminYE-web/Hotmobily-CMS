<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'preview_summary_custom_rows')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->json('preview_summary_custom_rows')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'preview_summary_custom_rows')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('preview_summary_custom_rows');
            });
        }
    }
};
