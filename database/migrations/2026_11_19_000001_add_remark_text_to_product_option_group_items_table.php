<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_option_group_items', function (Blueprint $table): void {
            $table->text('remark_text')->nullable()->after('exact_qty');
        });
    }

    public function down(): void
    {
        Schema::table('product_option_group_items', function (Blueprint $table): void {
            $table->dropColumn('remark_text');
        });
    }
};
