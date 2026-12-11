<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_submissions', function (Blueprint $table): void {
            $table->string('cart_reference', 100)->nullable()->index();
        });

        DB::table('order_submissions')->whereNotNull('payload->cart_reference')
            ->select(['id', 'order_number', 'payload'])->chunkById(250, function ($rows): void {
                foreach ($rows as $row) {
                    $reference = json_decode((string) $row->payload, true)['cart_reference'] ?? null;
                    if (is_string($reference) && $reference !== '' && strlen($reference) <= 100
                        && str_starts_with($row->order_number, $reference.'-')) {
                        DB::table('order_submissions')->where('id', $row->id)->update(['cart_reference' => $reference]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('order_submissions', function (Blueprint $table): void {
            $table->dropIndex(['cart_reference']);
            $table->dropColumn('cart_reference');
        });
    }
};
