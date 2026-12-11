<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function createLegacyFaqTables(): void
    {
        Schema::create('faq_category', function (Blueprint $table): void {
            $table->id();
            $table->string('category_name');
            $table->string('url');
        });
        Schema::create('faq', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('category_id');
            $table->string('faq_name', 100)->nullable();
            $table->string('product_key', 50)->nullable();
            $table->timestamps();
        });
        Schema::create('faq_details', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('faq_id');
            $table->text('question')->nullable();
            $table->text('answer')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_02_000002_adopt_legacy_faq_tables.php'))->up();
    }
}
