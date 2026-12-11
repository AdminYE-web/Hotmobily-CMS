<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('option_dependencies') || Schema::hasColumn('option_dependencies', 'product_id')) {
            return;
        }

        Schema::table('option_dependencies', function (Blueprint $table): void {
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('option_dependencies', 'product_id')) {
            return;
        }
        if (DB::table('option_dependencies')->whereNotNull('product_id')->exists()) {
            throw new RuntimeException('Remove or reassign product-specific Option Dependencies before rolling back.');
        }

        Schema::table('option_dependencies', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('product_id');
        });
    }
};
