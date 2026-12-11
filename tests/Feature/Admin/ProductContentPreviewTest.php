<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Storefront\ProductController;
use App\Models\Admin;
use App\Models\Product;
use App\Models\ProductLayout;
use App\Support\ProductImportContext;
use Illuminate\Http\Request;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Mockery;
use Tests\TestCase;

class ProductContentPreviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('product_layouts', function (Blueprint $table): void {
            $table->id();
            $table->text('draft_layout_json')->nullable();
            $table->text('published_layout_json')->nullable();
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->nullable();
            $table->unsignedBigInteger('product_layout_id')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });
        Schema::create('product_pages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->text('draft_content_json');
            $table->text('published_content_json');
        });
    }

    private function product(): Product
    {
        $layout = ProductLayout::create(['draft_layout_json' => ['rows' => [
            ['columns' => [['blocks' => [
                ['id' => 'header-one', 'type' => 'product_header'],
                ['id' => 'accordion-one', 'type' => 'accordion', 'children' => [
                    ['id' => 'header-two', 'type' => 'product_header'],
                ]],
            ]]]],
        ]]]);

        return Product::create(['product_layout_id' => $layout->id, 'status' => 'draft']);
    }

    public function test_preview_uses_sanitized_snapshot_without_saving_or_publishing(): void
    {
        $product = $this->product();
        DB::table('product_pages')->insert(['product_id' => $product->id, 'draft_content_json' => '{"blocks":{}}', 'published_content_json' => '{"blocks":{"live":"unchanged"}}']);
        $before = DB::table('product_pages')->first();
        $view = Mockery::mock(View::class);
        $view->shouldReceive('render')->once()->andReturn('<html>Preview</html>');
        $renderer = Mockery::mock(ProductController::class);
        $renderer->shouldReceive('renderProduct')->once()->withArgs(function (Product $actual, bool $draft, array $snapshot) use ($product): bool {
            return $actual->id === $product->id && $draft
                && $snapshot['header-one']['title'] === 'Edited title'
                && $snapshot['header-two']['title'] === 'Second header'
                && ! isset($snapshot['not-in-layout'])
                && ! isset($snapshot['header-one']['unrecognized_field']);
        })->andReturn($view);
        $this->app->instance(ProductController::class, $renderer);

        $this->actingAs(new Admin(['email' => 'admin@example.test']), 'admin')
            ->postJson(route('admin.products.content.preview', $product), ['blocks' => [
                'header-one' => ['title' => 'Edited title', 'unrecognized_field' => '<script>bad()</script>'],
                'header-two' => ['title' => 'Second header'],
                'not-in-layout' => ['title' => 'Ignored'],
            ]])->assertOk()->assertSee('Preview')->assertHeader('Cache-Control', 'no-store, private');

        $this->assertEquals($before, DB::table('product_pages')->first());
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'draft']);
    }

    public function test_preview_requires_admin_authentication(): void
    {
        $this->postJson(route('admin.products.content.preview', $this->product()), ['blocks' => []])->assertUnauthorized();
    }

    public function test_url_import_keeps_slashless_product_urls_and_retries_the_other_path_on_not_found(): void
    {
        (require database_path('migrations/2026_12_02_000001_create_button_group_presets_table.php'))->up();
        (require database_path('migrations/2026_11_16_000000_create_heading_presets_table.php'))->up();

        $source = 'https://hotmobily.jp/products/acrylic/connectable-acrylic-keyholder';
        $html = '<main><h1>Connectable Acrylic Keyholder</h1><div class="accordion-item">'
            .'<label>Attachments</label><div class="accordion-content">'
            .str_repeat('<p>Attachment details.</p>', 137).'</div></div></main>';
        Http::preventStrayRequests();
        Http::fake(static fn ($request) => match ($request->url()) {
            $source => Http::response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
            $source.'/' => Http::response('', 404),
            default => null,
        });

        $this->actingAs(new Admin(['email' => 'admin@example.test']), 'admin');
        $endpoint = '/api/v1/admin/products/import/preview';
        $this->postJson($endpoint, ['url' => $source])->assertOk()
            ->assertJsonPath('slug', 'connectable-acrylic-keyholder')
            ->assertJsonPath('summary.accordion', 1)
            ->assertJsonPath('summary.rich_text', 137);
        Http::assertSentCount(1);
        $this->postJson($endpoint, ['url' => $source.'/'])->assertOk()->assertJsonPath('name', 'Connectable Acrylic Keyholder');
        Http::assertSentCount(3);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_url_import_previews_cached_content_without_creating_or_consuming_a_draft(): void
    {
        $admin = new Admin(['email' => 'import-preview@example.test']);
        $request = Request::create('/');
        $request->setUserResolver(fn () => $admin);
        $token = '77ce061f-a3f9-4b2d-9f39-092b92faee53';
        $sourceImage = 'https://hotmobily.jp/products/example/banner.png';
        $key = ProductImportContext::previewKey($request, $token);
        Cache::put($key, [
            'name' => 'Imported product preview',
            'slug' => 'rubberstrap',
            'layout' => ['rows' => [[
                'id' => 'import-row',
                'columns' => [[
                    'id' => 'import-column',
                    'width' => 12,
                    'blocks' => [['id' => 'import-copy', 'type' => 'rich_text', 'settings' => []]],
                ]],
            ]]],
            'blocks' => ['import-copy' => [
                'content_format' => 'html',
                'content' => '<strong>Imported preview copy</strong><img src="'.$sourceImage.'" alt="Imported banner"><script>unsafeImportedScript()</script>',
            ]],
            'images' => [$sourceImage],
        ], 60);

        $url = route('admin.products.import.content-preview', $token);
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(new Admin(['email' => 'other-admin@example.test']), 'admin')->get($url)->assertNotFound();
        $preview = $this->actingAs($admin, 'admin')->get($url)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Import preview. Return to the Products tab to create the draft.')
            ->assertSee('<strong>Imported preview copy</strong>', false)
            ->assertDontSee('unsafeImportedScript')
            ->assertDontSee('/js/_setToInput_2026.js', false);

        $this->assertMatchesRegularExpression('/<img src="([^"]*preview-image\?[^"]+)"/', $preview->getContent());
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_layouts', 0);
        $this->assertDatabaseCount('product_pages', 0);
        $this->assertTrue(Cache::has($key));
        Cache::forget($key);
        $this->get($url)->assertNotFound();
    }

    public function test_import_preview_images_require_signed_urls_and_return_valid_image_bytes(): void
    {
        $source = 'https://hotmobily.jp/products/example/banner.png';
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jG5sAAAAASUVORK5CYII=');
        Http::fake([$source => Http::response($png, 200)]);

        $url = URL::temporarySignedRoute('admin.products.import.preview-image', now()->addMinute(), ['source' => $source]);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('admin.products.import.preview-image', ['source' => $source]))->assertForbidden();
        Http::assertSentCount(1);
    }

    public function test_preview_validates_payload(): void
    {
        $this->actingAs(new Admin(['email' => 'admin@example.test']), 'admin')
            ->postJson(route('admin.products.content.preview', $this->product()), ['blocks' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('blocks');
    }

    public function test_preview_rejects_products_without_a_layout(): void
    {
        $product = Product::create(['status' => 'draft']);
        $this->actingAs(new Admin(['email' => 'admin@example.test']), 'admin')
            ->postJson(route('admin.products.content.preview', $product), ['blocks' => []])->assertUnprocessable();
    }

    public function test_edit_metadata_is_only_rendered_in_visual_preview(): void
    {
        $data = ['block' => ['id' => 'actual-block', 'type' => 'divider'], 'contents' => [], 'product' => new Product(), 'publishedAt' => null];
        $publicHtml = view('products.partials.block', $data)->render();
        $previewHtml = view('products.partials.block', $data + ['visualEditorPreview' => true])->render();

        $this->assertStringNotContainsString('data-editor-block-id', $publicHtml);
        $this->assertStringContainsString('data-editor-block-id="actual-block"', $previewHtml);
        $this->assertStringContainsString('data-editor-block-type="divider"', $previewHtml);
    }
}
