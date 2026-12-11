<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('option_groups', function (Blueprint $table): void {
            $table->unsignedTinyInteger('color_card_columns')->default(5);
        });
    }

    public function down(): void
    {
        Schema::table('option_groups', function (Blueprint $table): void {
            $table->dropColumn('color_card_columns');
        });
    }
};
