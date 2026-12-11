<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['faq', 'faq_details'] as $name) {
            $columns = array_flip(Schema::getColumnListing($name));
            Schema::table($name, function (Blueprint $table) use ($name, $columns): void {
                if (! isset($columns['is_active'])) {
                    $table->boolean('is_active')->default(true);
                }
                if (! isset($columns['sort_order'])) {
                    $table->unsignedInteger('sort_order')->default(0);
                }
                if ($name === 'faq') {
                    if (! isset($columns['product_link'])) {
                        $table->string('product_link', 2000)->nullable();
                    }
                    if (! isset($columns['product_link_text'])) {
                        $table->string('product_link_text', 500)->nullable();
                    }
                }
            });
        }

        if (Schema::hasTable('faqs')) {
            DB::transaction(fn () => $this->moveEntries());
        }
    }

    private function moveEntries(): void
    {
        $groups = DB::table('faq_category')->pluck('id', 'url')->mapWithKeys(
            fn ($id, $url) => [pathinfo($url, PATHINFO_FILENAME) => $id]
        );
        $productIds = [];
        foreach (DB::table('faqs')->where('entry_type', 'product')->orderBy('id')->cursor() as $entry) {
            $categoryId = $groups->get($entry->category);
            if ($categoryId === null || ($entry->category === 'product' && ! filled($entry->material))) {
                continue;
            }
            $existing = DB::table('faq')->where('category_id', $categoryId)
                ->where('product_key', $entry->category === 'product' ? $entry->material : null)
                ->orderBy('id')->first();
            if ($existing) {
                DB::table('faq')->where('id', $existing->id)->update([
                    'product_link' => $existing->product_link ?: $entry->product_link,
                    'product_link_text' => $existing->product_link_text ?: $entry->product_link_text,
                ]);
                $productIds[$entry->id] = $existing->id;
            } else {
                $productIds[$entry->id] = DB::table('faq')->insertGetId([
                    'category_id' => $categoryId,
                    'product_key' => Str::substr($entry->material ?? '', 0, 50) ?: null,
                    'faq_name' => Str::substr($entry->question_name ?: $entry->material ?: $entry->category, 0, 100),
                    'product_link' => $entry->product_link,
                    'product_link_text' => $entry->product_link_text,
                    'is_active' => $entry->is_active,
                    'sort_order' => $entry->sort_order,
                    'created_at' => $entry->created_at,
                    'updated_at' => $entry->updated_at,
                ]);
            }
        }

        DB::table('faqs')->where('entry_type', 'faq')->orderBy('id')->each(function ($entry) use ($groups, $productIds): void {
            if (! filled($entry->question) || ! $groups->has($entry->category)) {
                return;
            }
            $candidates = DB::table('faq')->where('category_id', $groups->get($entry->category));
            $group = $entry->category === 'product'
                ? ((clone $candidates)->where('id', $productIds[$entry->product_id] ?? 0)->value('id')
                    ?? $candidates->where('product_key', $entry->material)->orderBy('id')->value('id'))
                : $candidates->orderBy('id')->value('id');
            if ($group && ! DB::table('faq_details')->where('faq_id', $group)->where('question', $entry->question)->exists()) {
                DB::table('faq_details')->insert([
                    'faq_id' => $group,
                    'question' => $entry->question,
                    'answer' => $entry->answer,
                    'is_active' => $entry->is_active,
                    'sort_order' => $entry->sort_order,
                    'created_at' => $entry->created_at,
                    'updated_at' => $entry->updated_at,
                ]);
            }
        });

        $productIds = array_intersect_key($productIds, DB::table('faqs')
            ->where('entry_type', 'product')->where('category', 'product')->pluck('id', 'id')->all());
        foreach (['product_pages' => ['draft_content_json', 'published_content_json'], 'product_content_revisions' => ['snapshot_json']] as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                $this->remapSnapshots($table, $column, $productIds);
            }
        }
    }

    private function remapSnapshots(string $table, string $column, array $productIds): void
    {
        DB::table($table)->select('id', $column)->where($column, 'like', '%"faq_product_id"%')
            ->chunkById(100, function ($rows) use ($table, $column, $productIds): void {
                foreach ($rows as $row) {
                    $snapshot = json_decode($row->$column, true, flags: JSON_THROW_ON_ERROR);
                    $changed = false;
                    array_walk_recursive($snapshot, function (&$value, $key) use ($productIds, &$changed): void {
                        if ($key === 'faq_product_id' && isset($productIds[(int) $value])) {
                            $newId = $productIds[(int) $value];
                            $changed = $changed || (int) $value !== (int) $newId;
                            $value = $newId;
                        }
                    });
                    if ($changed) {
                        $update = [$column => json_encode($snapshot, JSON_THROW_ON_ERROR)];
                        if ($column === 'snapshot_json') {
                            unset($snapshot['restored_from_version']);
                            $update['snapshot_hash'] = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
                        }
                        DB::table($table)->where('id', $row->id)->update($update);
                    }
                }
            });
    }

    public function down(): void
    {
        // Keep adopted FAQ entries, metadata and the remapped content references.
    }
};
