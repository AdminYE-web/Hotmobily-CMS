<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_option_groups', function (Blueprint $table): void {
            $table->text('help_text')->nullable();
            $table->text('remark_text')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_option_groups', function (Blueprint $table): void {
            $table->dropColumn(['help_text', 'remark_text']);
        });
    }
};
