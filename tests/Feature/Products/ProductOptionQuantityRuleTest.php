<?php

namespace Tests\Feature\Products;

use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\ProductController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductOptionQuantityRuleTest extends TestCase
{
    private int $productId;

    private int $optionId;

    private string $productSlug = 'quantity-rule-test';

    protected function setUp(): void
    {
        parent::setUp();

        foreach ($this->testTables() as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status');
        });

        Schema::create('product_option_steps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('step_name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_summary_step')->default(false);
        });

        Schema::create('option_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('group_code');
            $table->string('group_name');
            $table->string('display_type')->default('radio_list');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_required')->default(false);
        });

        Schema::create('product_option_groups', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('option_group_id');
            $table->unsignedBigInteger('product_option_step_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('has_option_configuration')->default(true);
        });
        (require database_path('migrations/2026_11_10_000200_add_quantity_limits_to_product_option_groups_table.php'))->up();

        Schema::create('product_options', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('option_group_id');
            $table->string('option_code');
            $table->string('option_name');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_disabled')->default(false);
        });

        Schema::create('product_option_group_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_option_group_id');
            $table->unsignedBigInteger('product_option_id');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('quantity_rule')->default('no_limit');
            $table->unsignedInteger('min_qty')->nullable();
            $table->unsignedInteger('max_qty')->nullable();
            $table->unsignedInteger('exact_qty')->nullable();
        });

        $this->productId = DB::table('products')->insertGetId([
            'name' => 'Quantity Rule Product',
            'slug' => $this->productSlug,
            'status' => 'active',
        ]);

        $optionGroupId = DB::table('option_groups')->insertGetId([
            'group_code' => 'TYPE',
            'group_name' => 'Product Type',
            'display_type' => 'radio_list',
            'is_active' => true,
            'is_required' => true,
        ]);

        $assignmentId = DB::table('product_option_groups')->insertGetId([
            'product_id' => $this->productId,
            'option_group_id' => $optionGroupId,
            'product_option_step_id' => null,
            'sort_order' => 1,
            'has_option_configuration' => true,
        ]);

        $this->optionId = DB::table('product_options')->insertGetId([
            'option_group_id' => $optionGroupId,
            'option_code' => 'STANDARD',
            'option_name' => 'Standard',
            'is_active' => true,
            'is_disabled' => false,
        ]);

        DB::table('product_option_group_items')->insert([
            'product_option_group_id' => $assignmentId,
            'product_option_id' => $this->optionId,
            'sort_order' => 1,
            'is_default' => true,
            'is_active' => true,
            'quantity_rule' => 'min_max_range',
            'min_qty' => 100,
            'max_qty' => 300,
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->testTables() as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_rejects_quantity_above_the_selected_options_maximum(): void
    {
        $this->from('/products/'.$this->productSlug)
            ->post(route('products.customer.store', ['productPath' => $this->productSlug]), [
                'quantity' => 500,
                'selected_option_ids' => [$this->optionId],
            ])
            ->assertSessionHasErrors(['quantity']);

        $this->assertFalse(session()->has('configured_order_'.$this->productId));
    }

    public function test_accepts_quantity_inside_the_selected_options_range(): void
    {
        $this->post(route('products.customer.store', ['productPath' => $this->productSlug]), [
            'quantity' => 250,
            'selected_option_ids' => [$this->optionId],
        ])->assertRedirect(route('products.customer', ['productPath' => $this->productSlug]));

        $this->assertSame(
            250,
            session()->get('configured_order_'.$this->productId.'.quantity')
        );
    }

    public function test_rejects_out_of_range_quantity_for_estimate_pdf_too(): void
    {
        $this->from('/products/'.$this->productSlug)
            ->post(route('products.estimate.pdf', ['productPath' => $this->productSlug]), [
                'quantity' => 500,
                'selected_option_ids' => [$this->optionId],
            ])
            ->assertSessionHasErrors(['quantity']);
    }

    public function test_exact_quantity_option_accepts_only_its_configured_quantity(): void
    {
        DB::table('product_option_group_items')
            ->where('product_option_id', $this->optionId)
            ->update([
                'quantity_rule' => 'exact_quantity_only',
                'min_qty' => null,
                'max_qty' => null,
                'exact_qty' => 10,
            ]);

        $this->post(route('products.customer.store', ['productPath' => $this->productSlug]), [
            'quantity' => 10,
            'selected_option_ids' => [$this->optionId],
        ])->assertRedirect(route('products.customer', ['productPath' => $this->productSlug]));

        $this->assertSame(10, session()->get('configured_order_'.$this->productId.'.quantity'));

        $this->from('/products/'.$this->productSlug)
            ->post(route('products.customer.store', ['productPath' => $this->productSlug]), [
                'quantity' => 11,
                'selected_option_ids' => [$this->optionId],
            ])
            ->assertSessionHasErrors(['quantity']);
    }

    private function addQuantityGroup(?int $min, ?int $max): int
    {
        $groupId = DB::table('option_groups')->insertGetId([
            'group_code' => 'quantity', 'group_name' => 'Quantity', 'display_type' => 'quantity_input', 'is_active' => true, 'is_required' => true,
        ]);
        DB::table('product_option_groups')->insert([
            'product_id' => $this->productId, 'option_group_id' => $groupId, 'product_option_step_id' => null,
            'has_option_configuration' => true, 'quantity_min' => $min, 'quantity_max' => $max,
        ]);
        return $groupId;
    }

    public function test_quantity_group_limits_apply_without_any_selected_options(): void
    {
        $this->addQuantityGroup(10, 200);
        foreach ([9, 201] as $quantity) {
            $this->post(route('products.customer.store', ['productPath' => $this->productSlug]), ['quantity' => $quantity])
                ->assertSessionHasErrors('quantity');
            $this->assertFalse(session()->has('configured_order_'.$this->productId));
        }
        foreach ([10, 200] as $quantity) {
            $this->post(route('products.customer.store', ['productPath' => $this->productSlug]), ['quantity' => $quantity])
                ->assertRedirect(route('products.customer', ['productPath' => $this->productSlug]));
            $this->assertSame($quantity, session()->get('configured_order_'.$this->productId.'.quantity'));
        }
    }

    public function test_quantity_group_limits_intersect_with_selected_option_rules(): void
    {
        $this->addQuantityGroup(150, 200);
        foreach ([125, 250] as $quantity) {
            $this->post(route('products.customer.store', ['productPath' => $this->productSlug]), ['quantity' => $quantity, 'selected_option_ids' => [$this->optionId]])
                ->assertSessionHasErrors('quantity');
        }
        $this->post(route('products.customer.store', ['productPath' => $this->productSlug]), ['quantity' => 175, 'selected_option_ids' => [$this->optionId]])
            ->assertRedirect(route('products.customer', ['productPath' => $this->productSlug]));
    }

    public function test_admin_saves_quantity_group_limits_and_rejects_inverted_range(): void
    {
        $groupId = $this->addQuantityGroup(null, null);
        foreach (['product_option_groups' => new \App\Models\ProductOptionGroup, 'product_option_steps' => new \App\Models\ProductOptionStep] as $name => $model) {
            Schema::table($name, function (Blueprint $table) use ($name, $model): void {
                foreach ($model->getFillable() as $field) if (!Schema::hasColumn($name, $field)) $table->text($field)->nullable();
                $table->timestamps();
            });
        }
        Schema::table('products', function (Blueprint $table): void {
            $table->boolean('show_notice')->default(false);
            $table->text('notice_text')->nullable();
            $table->text('complete_head_text')->nullable();
            $table->timestamps();
        });
        $this->actingAs(new \App\Models\Admin(['email' => 'qa@example.test']), 'admin');
        $data = ['option_group_ids' => [$groupId], 'steps' => [['key' => 'step-1', 'id' => 1, 'name' => 'Step 1']], 'option_group_steps' => [$groupId => 'step-1'], 'quantity_limits' => [$groupId => ['min' => 20, 'max' => 500]]];
        $this->put(route('admin.products.options.update', $this->productId), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('product_option_groups', ['product_id' => $this->productId, 'option_group_id' => $groupId, 'quantity_min' => 20, 'quantity_max' => 500]);
        $data['quantity_limits'][$groupId] = ['min' => 500, 'max' => 20];
        $this->put(route('admin.products.options.update', $this->productId), $data)->assertSessionHasErrors('quantity_limits.'.$groupId.'.max');
        $this->assertDatabaseHas('product_option_groups', ['option_group_id' => $groupId, 'quantity_min' => 20, 'quantity_max' => 500]);
        $data['quantity_limits'][$groupId] = ['min' => '', 'max' => ''];
        $this->put(route('admin.products.options.update', $this->productId), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('product_option_groups', ['option_group_id' => $groupId, 'quantity_min' => null, 'quantity_max' => null]);
    }

    public function test_discount_schedule_uses_japan_time_and_keeps_unscheduled_discounts_active(): void
    {
        $product = new \App\Models\Product([
            'discount_percent' => '10.25',
            'discount_starts_at' => '2026-12-14T09:00',
            'discount_ends_at' => '2026-12-14T10:30',
        ]);
        $controller = new class extends ProductController
        {
            public function pricing(\App\Models\Product $product): array
            {
                return $this->storefrontOrderPricing($product);
            }
        };

        $this->assertSame('2026-12-14T09:00', $product->toArray()['discount_starts_at']);
        foreach ([
            '2026-12-13 23:59:59 UTC' => 0,
            '2026-12-14 00:00:00 UTC' => 1025,
            '2026-12-14 01:29:59 UTC' => 1025,
            '2026-12-14 01:30:00 UTC' => 0,
        ] as $time => $expected) {
            $this->travelTo(\Illuminate\Support\Carbon::parse($time), function () use ($controller, $product, $expected) {
                $pricing = $controller->pricing($product);
                $this->assertSame($expected, $pricing['discount_basis_points']);
                $this->assertSame(1025, $pricing['discount_schedule']['basis_points']);
                $this->assertSame($product->discount_starts_at->getTimestamp(), $pricing['discount_schedule']['starts_at']);
            });
        }

        $this->assertSame(1025, (new \App\Models\Product(['discount_percent' => '10.25']))->activeDiscountBasisPoints());
    }

    public function test_product_discount_uses_the_subtotal_in_direct_orders_and_cart(): void
    {
        (require database_path('migrations/2026_12_14_000001_add_discount_percent_to_products_table.php'))->up();
        Schema::table('products', function (Blueprint $table): void {
            $table->string('order_flow')->default('cart');
            $table->string('price_display_type')->default('without_tax');
        });
        DB::table('products')->where('id', $this->productId)->update(['discount_percent' => 10]);

        $pricing = [
            'price_display_type' => 'without_tax', 'shipping_fee' => 800, 'shipping_free_minimum' => null,
            'discount_basis_points' => 1000,
            'product_rules' => [['conditions' => [], 'unit_surcharge' => 0, 'tiers' => [
                ['quantity' => 1, 'max_quantity' => null, 'unit_price' => 1530],
            ]]],
            'option_rules' => [[
                'target_option_id' => $this->optionId, 'conditions' => [], 'is_global' => false,
                'price_type' => 'per_piece', 'tiers' => [['quantity' => 1, 'additional_price' => 120]],
            ]],
        ];
        foreach ([ProductController::class, CartController::class] as $class) {
            $controller = $this->partialMock($class)->shouldAllowMockingProtectedMethods();
            $controller->shouldReceive('storefrontOrderPricing')->andReturn($pricing);
            $controller->shouldReceive('storefrontOptionDependencies')->andReturn([]);
        }

        $product = ['productPath' => $this->productSlug];
        $itemId = (string) Str::uuid();
        $options = ['quantity' => 100, 'selected_option_ids' => [$this->optionId]];
        $this->post(route('cart.add', $product), ['item_id' => $itemId] + $options)
            ->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))->assertViewHas('items', fn ($items) =>
            $items[$itemId]->quote === [
                'product' => 153000, 'subtotal' => 165000, 'discount' => 16500,
                'shipping' => 800, 'tax' => 14930, 'total' => 164230,
            ]);

        DB::table('products')->where('id', $this->productId)->update(['order_flow' => 'direct']);
        $this->post(route('products.customer.store', $product), $options + [
            'total_amount' => 1, 'discount_amount' => 1,
            'price_rows' => [['kind' => 'discount', 'label' => 'Discount', 'amount' => 1]],
        ])->assertRedirect(route('products.customer', $product))
            ->assertSessionHas('configured_order_'.$this->productId.'.discount_amount', 16500)
            ->assertSessionHas('configured_order_'.$this->productId.'.price_rows.0.amount', 16500)
            ->assertSessionHas('configured_order_'.$this->productId.'.total_amount', 164230);
    }

    public function test_option_quantity_prices_cart_and_direct_orders_by_total_attachment_count(): void
    {
        (require database_path('migrations/2026_12_10_000001_add_option_quantity_to_product_option_groups_table.php'))->up();
        Schema::table('products', function (Blueprint $table): void {
            $table->string('order_flow')->default('cart');
        });

        $sourceId = DB::table('product_options')->where('id', $this->optionId)->value('option_group_id');
        $noneId = DB::table('product_options')->insertGetId([
            'option_group_id' => $sourceId, 'option_code' => 'none', 'option_name' => 'なし',
        ]);
        DB::table('product_option_group_items')->insert([
            'product_option_group_id' => DB::table('product_option_groups')->where('option_group_id', $sourceId)->value('id'),
            'product_option_id' => $noneId,
        ]);
        $groupId = DB::table('option_groups')->insertGetId([
            'group_code' => 'attachment_quantity', 'group_name' => 'アタッチメントの個数', 'display_type' => 'option_quantity',
        ]);
        DB::table('product_option_groups')->insert([
            'product_id' => $this->productId, 'option_group_id' => $groupId,
            'quantity_min' => 1, 'quantity_max' => 10,
            'option_quantity' => json_encode(['group_id' => $sourceId, 'none_option_id' => $noneId, 'default' => 1]),
        ]);
        $priceRule = fn (int $optionId) => [
            'target_option_id' => $optionId, 'conditions' => [], 'is_global' => false, 'price_type' => 'per_piece',
            'tiers' => [['quantity' => 1, 'additional_price_with_tax' => 11]],
        ];
        $pricing = [
            'price_display_type' => 'with_tax', 'shipping_fee' => 0, 'shipping_free_minimum' => 0,
            'discount_basis_points' => 0,
            'product_rules' => [['conditions' => [], 'unit_surcharge_with_tax' => 0, 'tiers' => [
                ['quantity' => 1, 'max_quantity' => null, 'unit_price_with_tax' => 100],
            ]]],
            'option_rules' => [$priceRule($this->optionId), $priceRule($noneId)],
        ];
        foreach ([ProductController::class, CartController::class] as $class) {
            $controller = $this->partialMock($class)->shouldAllowMockingProtectedMethods();
            $controller->shouldReceive('storefrontOrderPricing')->andReturn($pricing);
            $controller->shouldReceive('storefrontOptionDependencies')->andReturn([]);
        }

        $product = ['productPath' => $this->productSlug];
        $itemId = (string) Str::uuid();
        $options = ['quantity' => 100, 'selected_option_ids' => [$this->optionId], 'option_quantities' => [$groupId => 3]];
        $this->post(route('cart.add', $product), ['item_id' => $itemId] + $options)
            ->assertRedirect(route('cart.index'))->assertSessionHas("configured_cart.items.{$itemId}.option_quantities.{$groupId}", 3);
        $this->get(route('cart.index'))->assertOk()->assertViewHas('items', fn ($items) =>
            $items[$itemId]->quote['total'] === 13300 && $items[$itemId]->chargeLines[$this->optionId]['per_piece']['quantity'] === 300);

        $invalid = array_replace($options, ['option_quantities' => [$groupId => 11]]);
        $this->post(route('cart.add', $product), ['item_id' => $itemId, 'editing' => 1] + $invalid)
            ->assertSessionHasErrors('option_quantities.'.$groupId);
        $this->post(route('products.estimate.pdf', $product), $invalid)
            ->assertSessionHasErrors('option_quantities.'.$groupId);

        $direct = $options + [
            'total_amount' => 1,
            'price_rows' => [['key' => 'group-'.$sourceId, 'kind' => 'charge', 'label' => 'Attachment', 'amount' => 1]],
        ];
        $pdfRows = [['key' => 'group-'.$sourceId, 'kind' => 'charge', 'label' => 'Attachment', 'amount' => 1, 'price_type' => 'per_piece']];
        $this->post(route('products.estimate.pdf', $product), array_replace($direct, ['price_rows' => $pdfRows]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');

        DB::table('products')->where('id', $this->productId)->update(['order_flow' => 'direct']);
        $this->post(route('products.customer.store', $product), $direct)
            ->assertRedirect(route('products.customer', $product))
            ->assertSessionHas('configured_order_'.$this->productId.'.total_amount', 13300)
            ->assertSessionHas('configured_order_'.$this->productId.'.price_rows.0.amount', 3300);

        DB::table('products')->where('id', $this->productId)->update(['order_flow' => 'cart']);
        $this->post(route('cart.add', $product), [
            'item_id' => $itemId, 'editing' => 1, 'selected_option_ids' => [$noneId],
        ] + $options)->assertRedirect(route('cart.index'))
            ->assertSessionHas("configured_cart.items.{$itemId}.option_quantities.{$groupId}", 0);
        $this->get(route('cart.index'))->assertViewHas('items', fn ($items) => $items[$itemId]->quote['total'] === 10000);
    }

    /** @return list<string> */
    private function testTables(): array
    {
        return [
            'product_option_group_items',
            'product_options',
            'product_option_groups',
            'option_groups',
            'product_option_steps',
            'products',
        ];
    }
}
