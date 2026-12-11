<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products') || Schema::hasColumn('products', 'meta_title')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->string('meta_title', 255)->nullable()->after('product_code');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'meta_title')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('meta_title');
            });
        }
    }
};
