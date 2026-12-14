<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_options', function (Blueprint $table): void {
            $table->json('new_product_defaults')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_options', function (Blueprint $table): void {
            $table->dropColumn('new_product_defaults');
        });
    }
};
