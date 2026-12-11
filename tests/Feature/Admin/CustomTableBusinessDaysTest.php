<?php
namespace Tests\Feature\Admin;
use App\Models\Admin;
use App\Models\Product;
use App\Models\ProductLayout;
use App\Support\CustomTableBusinessDays;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
class CustomTableBusinessDaysTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/2026_10_22_000000_create_product_content_revisions_table.php'))->up();
        Schema::create('product_layouts', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->default('Gallery');
            $table->string('slug')->default('gallery');
            $table->string('status')->default('draft');
            $table->text('draft_layout_json')->nullable();
            $table->text('published_layout_json')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_layout_id')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });
        Schema::create('product_pages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->text('draft_content_json')->nullable();
            $table->text('published_content_json')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
        $this->createLegacyFaqTables();
    }


    private function table(): array
    {
        return array_replace(CustomTableBusinessDays::defaults(), ['title'=>'Shipping prices', 'description'=>'<p>Delivery information <a href="https://example.test/guide">Guide</a></p><script>bad()</script>', 'enable_business_days_switch'=>true,
            'rows'=>[['id'=>'r1','cells'=>[
                ['id'=>'price','width'=>50,'content'=>'528円 (52,800円)'],
                ['id'=>'date','width'=>50,'content'=>'11/25(水)','business_days'=>'10'],
            ]]],
        ]);
    }
    private function product(): Product
    {
        $schema=['version'=>2,'rows'=>[['id'=>'r1','columns'=>[['id'=>'c1','width'=>12,'blocks'=>[['id'=>'table1','type'=>'custom_table','settings'=>[]]]]]]]];
        $layout=ProductLayout::create(['draft_layout_json'=>$schema,'published_layout_json'=>$schema]);
        return Product::create(['product_layout_id'=>$layout->id]);
    }
    private function renderTable(array $table): string
    {
        return view('products.partials.block',['block'=>['id'=>'table1','type'=>'custom_table'], 'contents'=>['table1'=>$table]])->render();
    }
    public function test_save_reload_publish_keeps_switch_settings_and_separate_days(): void
    {
        $this->actingAs(new Admin(['email'=>'qa@example.test']),'admin');
        $product=$this->product();$table=$this->table();$table['show_business_days']=false;$table['business_days_label']='Show working days';
        $this->putJson('/api/v1/admin/products/'.$product->id.'/page',['blocks'=>['table1'=>$table]])->assertOk();
        $this->getJson('/api/v1/admin/products/'.$product->id.'/page')->assertOk()->assertJsonPath('data.content.blocks.table1.enable_business_days_switch',true)->assertJsonPath('data.content.blocks.table1.show_business_days',false)->assertJsonPath('data.content.blocks.table1.rows.0.cells.1.business_days',10);
        $this->postJson('/api/v1/admin/products/'.$product->id.'/page/publish')->assertOk();
        $saved=$product->page()->first()->published_content_json['blocks']['table1'];
        $this->assertStringContainsString('Delivery information', $saved['description']);
        $this->assertStringContainsString('https://example.test/guide', $saved['description']);
        $this->assertStringNotContainsString('<script', $saved['description']);
        $this->assertSame('Show working days',$saved['business_days_label']);$this->assertSame('11/25(水)',$saved['rows'][0]['cells'][1]['content']);$this->assertNull($saved['rows'][0]['cells'][0]['business_days']);
        $saved['rows'][0]['cells'][1]['business_days']=0;
        $this->putJson('/api/v1/admin/products/'.$product->id.'/page',['blocks'=>['table1'=>$saved]])->assertOk();
        $this->assertSame(0,$product->page()->first()->draft_content_json['blocks']['table1']['rows'][0]['cells'][1]['business_days']);
    }
    public function test_invalid_days_and_settings_are_rejected_without_changing_saved_table(): void
    {
        $this->actingAs(new Admin(['email'=>'qa@example.test']),'admin');$product=$this->product();$table=$this->table();
        $this->putJson('/api/v1/admin/products/'.$product->id.'/page',['blocks'=>['table1'=>$table]])->assertOk();
        foreach([-1,1.5,3651,'not days'] as $invalid){$bad=$table;$bad['rows'][0]['cells'][1]['business_days']=$invalid;$this->putJson('/api/v1/admin/products/'.$product->id.'/page',['blocks'=>['table1'=>$bad]])->assertUnprocessable();}
        $bad=$table;$bad['enable_business_days_switch']='wrong';$this->putJson('/api/v1/admin/products/'.$product->id.'/page',['blocks'=>['table1'=>$bad]])->assertUnprocessable();
        $this->assertSame(10,$product->page()->first()->draft_content_json['blocks']['table1']['rows'][0]['cells'][1]['business_days']);
    }
    public function test_flexible_table_preserves_rich_cell_formatting_and_escapes_plain_cells(): void
    {
        $this->actingAs(new Admin(['email' => 'qa@example.test']), 'admin');
        $product = $this->product();
        $table = $this->table();
        $table['rows'][0]['cells'][0]['content_format'] = 'html';
        $table['rows'][0]['cells'][0]['content'] = '<strong>Heading</strong><br><a href="/guide">Guide</a><script>bad()</script>';
        $table['rows'][0]['cells'][1]['content'] = "A < B\nSecond line";
        $table['rows'][0]['cells'][0]['font_size'] = 24;
        $table['rows'][0]['cells'][0]['font_weight'] = 600;
        $table['rows'][0]['cells'][1]['bold'] = true;

        $endpoint = '/api/v1/admin/products/'.$product->id.'/page';
        $this->putJson($endpoint, ['blocks' => ['table1' => $table]])->assertOk();
        $this->postJson($endpoint.'/publish')->assertOk();

        $saved = $product->page()->first()->published_content_json['blocks']['table1'];
        $this->assertSame('html', $saved['rows'][0]['cells'][0]['content_format']);
        $this->assertSame(24, $saved['rows'][0]['cells'][0]['font_size']);
        $this->assertSame(600, $saved['rows'][0]['cells'][0]['font_weight']);
        $this->assertSame(700, $saved['rows'][0]['cells'][1]['font_weight']);
        $this->assertNull($saved['rows'][0]['cells'][1]['font_size']);
        $html = $this->renderTable($saved);
        $this->assertStringContainsString('--custom-table-cell-font-size: 24px;', $html);
        $this->assertStringContainsString('font-weight: 600;', $html);
        $this->assertStringContainsString('font-weight: 700;', $html);
        $this->assertStringContainsString('<strong>Heading</strong>', $html);
        $this->assertStringContainsString('href="/guide"', $html);
        $this->assertStringNotContainsString('bad()', $html);
        $this->assertStringContainsString('A &lt; B<br', $html);
        $this->assertStringContainsString('Second line', $html);
    }

    public function test_frontend_switch_defaults_and_legacy_cells_keep_dates_and_prices(): void
    {
        $table=$this->table();$html=$this->renderTable($table);
        $this->assertStringContainsString('store-custom-table-description', $html);
        $this->assertStringContainsString('Delivery information', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('data-custom-table-days-toggle checked',$html);
        $this->assertStringContainsString('data-custom-table-day-count >10日</span>',$html);
        $this->assertStringContainsString('11/25(水)',$html);$this->assertStringContainsString('528円 (52,800円)',$html);
        $table['show_business_days']=false;$html=$this->renderTable($table);$this->assertStringContainsString('data-custom-table-day-count  hidden >10日</span>',$html);
        $table['enable_business_days_switch'] = false;
        $table['show_business_days'] = true;
        $table['calculate_shipping_dates'] = true;
        $table['rows'][0]['cells'][1]['calculate_shipping_date'] = true;
        $html = $this->renderTable($table);
        $this->assertStringNotContainsString('data-custom-table-days-toggle', $html);
        $this->assertStringContainsString('data-custom-table-day-count  hidden >10日</span>', $html);
        $this->assertStringContainsString('data-shipping-date-days="10" data-shipping-short-date', $html);
        $table=['title'=>'Legacy','rows'=>[['cells'=>[['width'=>100,'content'=>"11/25(水)\n10日"]]]]];
        $html=$this->renderTable($table);$this->assertStringNotContainsString('data-custom-table-days-toggle',$html);$this->assertStringContainsString('10日',$html);
    }

    public function test_linked_prices_can_display_unit_price_and_tax_breakdown_on_one_line(): void
    {
        $this->actingAs(new Admin(['email' => 'qa@example.test']), 'admin');
        $product = $this->product();
        $table = $this->table();
        $table['rows'][0]['cells'][0] += ['price_rule_id' => 8, 'price_quantity' => 50, 'price_display_format' => 'unit_inline'];
        $table['rows'][0]['cells'][1] += ['price_rule_id' => 8, 'price_quantity' => 50];
        $endpoint = '/api/v1/admin/products/'.$product->id.'/page';
        $this->putJson($endpoint, ['blocks' => ['table1' => $table]])->assertOk();
        $this->postJson($endpoint.'/publish')->assertOk();
        $saved = $product->page()->first()->published_content_json['blocks']['table1'];
        $this->assertSame('unit_inline', $saved['rows'][0]['cells'][0]['price_display_format']);
        $this->assertSame('detailed', $saved['rows'][0]['cells'][1]['price_display_format']);

        $html = view('products.partials.block', [
            'block' => ['id' => 'table1', 'type' => 'custom_table'],
            'contents' => ['table1' => $saved],
            'orderPricing' => ['product_rules' => [['id' => 8, 'tiers' => [
                ['quantity' => 1, 'max_quantity' => 10, 'unit_price' => 18000, 'unit_price_with_tax' => 19800],
                ['quantity' => 50, 'unit_price' => 975, 'unit_price_with_tax' => 1072],
            ]]]],
        ])->render();

        $this->assertStringContainsString('1,072円（税抜975円）', $html);
        $this->assertStringContainsString("53,600円<br />\n1,072円<br />\n48,750円(税抜)<br />\n975円(税抜)", $html);
        $this->assertSame('19,800円（税抜18,000円）', \App\Support\CustomTablePrices::forQuantity([
            ['quantity' => 1, 'max_quantity' => 10, 'unit_price' => 18000, 'unit_price_with_tax' => 19800],
        ], 5, 'unit_inline'));
    }

    public function test_linked_custom_table_can_show_both_unit_prices_on_separate_lines(): void
    {
        $this->actingAs(new Admin(['email' => 'qa@example.test']), 'admin');
        $product = $this->product();
        $table = $this->table();
        $table['rows'][0]['cells'][0] += ['price_rule_id' => 8, 'price_quantity' => 80, 'price_display_format' => 'unit_two_lines'];
        $table['typography'] = 'quantity_price';
        $endpoint = '/api/v1/admin/products/'.$product->id.'/page';
        $this->putJson($endpoint, ['blocks' => ['table1' => $table]])->assertOk();
        $this->postJson($endpoint.'/publish')->assertOk();
        $saved = $product->page()->first()->published_content_json['blocks']['table1'];
        $this->assertSame('unit_two_lines', $saved['rows'][0]['cells'][0]['price_display_format']);
        $this->assertSame('quantity_price', $saved['typography']);

        $html = view('products.partials.block', [
            'block' => ['id' => 'table1', 'type' => 'custom_table'],
            'contents' => ['table1' => $saved],
            'orderPricing' => ['product_rules' => [['id' => 8, 'tiers' => [
                ['quantity' => 50, 'unit_price' => 539, 'unit_price_with_tax' => 592],
                ['quantity' => 100, 'unit_price' => 487, 'unit_price_with_tax' => 535],
            ]]]],
        ])->render();

        $this->assertStringContainsString("592円<br />\n539円（税抜）", $html);
        $this->assertStringContainsString('class="store-custom-table store-custom-table--quantity-price"', $html);
    }

    public function test_total_and_unit_format_saves_the_tax_choice_for_each_cell(): void
    {
        $this->actingAs(new Admin(['email' => 'qa@example.test']), 'admin');
        $product = $this->product();
        $table = $this->table();
        $linked = ['price_rule_id' => 8, 'price_quantity' => 100, 'price_display_format' => 'total_and_unit'];
        $table['rows'][0]['cells'][0] += $linked + ['price_display_tax' => 'with_tax'];
        $table['rows'][0]['cells'][1] += $linked + ['price_display_tax' => 'without_tax'];
        $endpoint = '/api/v1/admin/products/'.$product->id.'/page';
        $this->putJson($endpoint, ['blocks' => ['table1' => $table]])->assertOk();
        $this->postJson($endpoint.'/publish')->assertOk();
        $saved = $product->page()->first()->published_content_json['blocks']['table1'];
        $this->assertSame(['with_tax', 'without_tax'], array_column($saved['rows'][0]['cells'], 'price_display_tax'));

        $html = view('products.partials.block', [
            'block' => ['id' => 'table1', 'type' => 'custom_table'],
            'contents' => ['table1' => $saved],
            'orderPricing' => ['product_rules' => [['id' => 8, 'tiers' => [
                ['quantity' => 100, 'unit_price' => 576, 'unit_price_with_tax' => 633],
            ]]]],
        ])->render();

        $this->assertStringContainsString("¥63,300<br />\n@¥633", $html);
        $this->assertStringContainsString("¥57,600<br />\n@¥576", $html);
        $this->assertSame('¥18,000', \App\Support\CustomTablePrices::forQuantity([
            ['quantity' => 1, 'max_quantity' => 10, 'unit_price' => 18000, 'unit_price_with_tax' => 19800],
        ], 5, 'total_and_unit', 'without_tax'));
    }
}
